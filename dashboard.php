<?php
require_once 'config.php';
session_start();
if (!isset($_SESSION["loggedin"])) { header("location: index.html"); exit; }

$user_id = $_SESSION["id"];

// Analytics: Compute aggregate spending structure per restaurant
$sql = "SELECT restaurant_name, SUM(price * quantity) as total_spent FROM placed_orders WHERE user_id = :uid GROUP BY restaurant_name";
$stmt = $pdo->prepare($sql);
$stmt->execute(['uid' => $user_id]);
$analytics_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

$labels = [];
$spending = [];
foreach($analytics_data as $row) {
    $labels[] = $row['restaurant_name'];
    $spending[] = $row['total_spent'];
}

// Fetch general full historical transaction list
$sql_history = "SELECT dish_name, restaurant_name, price, quantity, order_date, status FROM placed_orders WHERE user_id = :uid ORDER BY order_date DESC";
$stmt_history = $pdo->prepare($sql_history);
$stmt_history->execute(['uid' => $user_id]);
$history = $stmt_history->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>SmartCanteen - Personal Dashboard</title>
    <!-- Include Chart.js for data visualization metrics as requested in report -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; background: #fafafa; }
        .navbar { background: #0056b3; padding: 15px; color: white; display: flex; justify-content: space-between; align-items: center; }
        .navbar a { color: white; text-decoration: none; margin-left: 20px; }
        .container { max-width: 1000px; margin: 30px auto; padding: 0 20px; display: flex; flex-direction: column; gap: 30px;}
        .dashboard-row { display: flex; gap: 20px; flex-wrap: wrap; }
        .card { background: white; padding: 20px; border-radius: 6px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); flex: 1; min-width: 300px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        table, th, td { border: 1px solid #ddd; }
        th, td { padding: 10px; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>
    <div class="navbar">
        <span>Dashboard - <?php echo htmlspecialchars($_SESSION["name"]); ?></span>
        <div>
            <a href="restaurant.php">Restaurants</a>
            <a href="cart.php">My Cart</a>
            <a href="dashboard.php">Dashboard</a>
            <a href="auth.php?action=logout">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <div class="dashboard-row">
            <!-- Spending Visualisation Card -->
            <div class="card">
                <h3>Your Spending Trends (₹)</h3>
                <canvas id="spendingChart" width="400" height="200"></canvas>
            </div>
        </div>

        <!-- History Log Card -->
        <div class="card">
            <h3>Your Order History Records</h3>
            <table>
            <thead>
            <tr>
            <th>Token ID</th>
            <th>Dish Name</th>
            <th>Restaurant</th>
            <th>Price</th>
            <th>Quantity</th>
            <th>Date Ordered</th>
            <th>Status Tracking</th>
            </tr>
            </thead>
            <tbody>
            <?php
            // Fetch order list including token_number
            $sql_history = "SELECT dish_name, restaurant_name, price, quantity, order_date, status, token_number FROM placed_orders WHERE user_id = :uid ORDER BY order_date DESC";
            $stmt_history = $pdo->prepare($sql_history);
            $stmt_history->execute(['uid' => $user_id]);
            $history = $stmt_history->fetchAll();

            foreach($history as $order):
                ?>
                <tr>
                <td>
                <span style="background: #e1f5fe; color: #0288d1; padding: 4px 8px; border-radius: 4px; font-weight: bold; font-family: monospace; font-size:15px;">
                #<?php echo $order['token_number']; ?>
                </span>
                </td>
                <td><?php echo htmlspecialchars($order['dish_name']); ?></td>
                <td><?php echo htmlspecialchars($order['restaurant_name']); ?></td>
                <td>₹<?php echo htmlspecialchars($order['price']); ?></td>
                <td><?php echo htmlspecialchars($order['quantity']); ?></td>
                <td><?php echo htmlspecialchars($order['order_date']); ?></td>
                <td>
                <?php if($order['status'] === 'Pending'): ?>
                <span style="background: #fff3cd; color: #856404; padding: 3px 8px; border-radius: 12px; font-size: 12px; font-weight: bold;">Preparing...</span>
                <?php else: ?>
                <span style="background: #d4edda; color: #155724; padding: 3px 8px; border-radius: 12px; font-size: 12px; font-weight: bold;">Collected ✓</span>
                <?php endif; ?>
                </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        // Injecting dynamic backend data safely into Chart.js
        const ctx = document.getElementById('spendingChart').getContext('2d');
        const spendingChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($labels); ?>,
                datasets: [{
                    label: 'Total Expenses Per Outlet (₹)',
                    data: <?php echo json_encode($spending); ?>,
                    backgroundColor: ['#0056b3', '#28a745', '#ffc107', '#dc3545'],
                    borderWidth: 1
                }]
            },
            options: {
                scales: { y: { beginAtZero: true } }
            }
        });
    </script>
</body>
</html>
