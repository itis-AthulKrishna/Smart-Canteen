<?php
require_once 'config.php';
session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: index.html");
    exit;
}

$user_id = $_SESSION["id"];

// Fetch current active items in the cart for the logged-in student
$sql = "SELECT id, dish_name, restaurant_name, price, quantity FROM cart WHERE user_id = :uid";
$stmt = $pdo->prepare($sql);
$stmt->execute(['uid' => $user_id]);
$cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate running checkout totals
$total_amount = 0;
foreach ($cart_items as $item) {
    $total_amount += ($item['price'] * $item['quantity']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>SmartCanteen - Your Cart</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; background: #fafafa; }
        .navbar { background: #0056b3; padding: 15px; color: white; display: flex; justify-content: space-between; align-items: center; }
        .navbar a { color: white; text-decoration: none; margin-left: 20px; }
        .container { max-width: 800px; margin: 30px auto; padding: 0 20px; }
        .cart-table { width: 100%; border-collapse: collapse; background: white; border-radius: 6px; overflow: hidden; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        .cart-table th, .cart-table td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; }
        .cart-table th { background: #f2f2f2; }
        .remove-btn { background: #dc3545; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; }
        .checkout-box { margin-top: 20px; background: white; padding: 20px; text-align: right; border-radius: 6px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        .checkout-btn { background: #0056b3; color: white; border: none; padding: 12px 24px; font-size: 16px; border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block; }
        .checkout-btn:hover { background: #004085; }
        .empty-msg { text-align: center; padding: 40px; background: white; border-radius: 6px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
    </style>
</head>
<body>
    <div class="navbar">
        <span>Shopping Cart - <?php echo htmlspecialchars($_SESSION["name"]); ?></span>
        <div>
            <a href="restaurant.php">Restaurants</a>
            <a href="cart.php">My Cart</a>
            <a href="dashboard.php">Dashboard</a>
            <a href="auth.php?action=logout">Logout</a>
        </div>
    </div>

    <div class="container">
        <h2>Your Selected Dishes</h2>
        
        <?php if (count($cart_items) > 0): ?>
            <table class="cart-table">
                <thead>
                    <tr>
                        <th>Dish</th>
                        <th>Restaurant</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cart_items as $item): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['dish_name']); ?></td>
                            <td><?php echo htmlspecialchars($item['restaurant_name']); ?></td>
                            <td>₹<?php echo htmlspecialchars(number_format($item['price'], 2)); ?></td>
                            <td><?php echo htmlspecialchars($item['quantity']); ?></td>
                            <td>
                                <form action="cart_actions.php?action=remove" method="POST" style="margin:0;">
                                    <input type="hidden" name="cart_id" value="<?php echo $item['id']; ?>">
                                    <button type="submit" class="remove-btn">Remove</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="checkout-box">
                <h3>Grand Total: ₹<?php echo htmlspecialchars(number_format($total_amount, 2)); ?></h3>
                <a href="cart_actions.php?action=checkout" class="checkout-btn">Place Order & Pay</a>
            </div>
        <?php else: ?>
            <div class="empty-msg">
                <p>Your cart is currently empty.</p>
                <a href="restaurant.php" style="color: #0056b3;">Go browse menu items</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
