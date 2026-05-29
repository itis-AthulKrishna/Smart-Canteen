<?php
require_once 'config.php';
session_start();

// Enforce strict administrative identity routing
if (!isset($_SESSION["loggedin"]) || $_SESSION["role"] !== 'admin') {
    header("location: index.html");
    exit;
}

// ACTION 1: Handle insertion processing for new items
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_GET['admin_act']) && $_GET['admin_act'] == 'add_item') {
    $d_name = trim($_POST['dish_name']);
    $r_name = $_POST['restaurant_name'];
    $price = floatval($_POST['price']);
    $cat = $_POST['category'];

    $sql = "INSERT INTO menu (dish_name, restaurant_name, price, category, is_available) VALUES (?, ?, ?, ?, 1)";
    $pdo->prepare($sql)->execute([$d_name, $r_name, $price, $cat]);
    header("location: canteen.php?msg=item_inserted");
    exit;
}

// ACTION 2: Handle insertion processing for a NEW RESTAURANT
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_GET['admin_act']) && $_GET['admin_act'] == 'add_restaurant') {
    $new_res_name = trim($_POST['new_restaurant_name']);

    if(!empty($new_res_name)) {
        try {
            $sql = "INSERT INTO restaurants (restaurant_name) VALUES (?)";
            $pdo->prepare($sql)->execute([$new_res_name]);
            header("location: canteen.php?msg=restaurant_added");
            exit;
        } catch (PDOException $e) {
            header("location: canteen.php?error=restaurant_exists");
            exit;
        }
    }
}

// ACTION 3: Toggle item availability variables
if (isset($_GET['toggle_id'])) {
    $t_id = intval($_GET['toggle_id']);
    $curr = intval($_GET['current_state']);
    $new_state = ($curr === 1) ? 0 : 1;

    $sql = "UPDATE menu SET is_available = ? WHERE id = ?";
    $pdo->prepare($sql)->execute([$new_state, $t_id]);
    header("location: canteen.php?msg=availability_changed");
    exit;
}

// ACTION 4: Absolute removal processing rules for dishes
if (isset($_GET['delete_id'])) {
    $d_id = intval($_GET['delete_id']);
    $sql = "DELETE FROM menu WHERE id = ?";
    $pdo->prepare($sql)->execute([$d_id]);
    header("location: canteen.php?msg=item_purged");
    exit;
}

// ACTION 5: Update order delivery state
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['order_id'])) {
    $sql_update = "UPDATE placed_orders SET status = 'Delivered' WHERE id = ?";
    $pdo->prepare($sql_update)->execute([intval($_POST['order_id'])]);
    header("location: canteen.php?msg=order_shipped");
    exit;
}

// Fetch complete system states to load into backend tables
$orders = $pdo->query("SELECT po.*, u.name FROM placed_orders po JOIN users u ON po.user_id = u.id ORDER BY po.order_date DESC")->fetchAll(PDO::FETCH_ASSOC);
$menu_items = $pdo->query("SELECT * FROM menu ORDER BY restaurant_name, dish_name ASC")->fetchAll(PDO::FETCH_ASSOC);

// Fetch dynamic restaurants list from database
$restaurant_list = $pdo->query("SELECT * FROM restaurants ORDER BY restaurant_name ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Canteen HQ - Master Panel</title>
<style>
body { font-family: Arial, sans-serif; background: #f4f6f9; margin: 0; }
.header { background: #212529; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
.container { max-width: 1300px; margin: 30px auto; padding: 0 20px; display: grid; grid-template-columns: 2fr 1fr; gap: 30px; }
.box { background: white; padding: 20px; border-radius: 6px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); margin-bottom: 20px;}
table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 14px;}
th, td { padding: 10px; border-bottom: 1px solid #ddd; text-align: left; }
th { background: #f8f9fa; }
.btn { padding: 6px 12px; border-radius: 4px; border: none; cursor: pointer; text-decoration: none; font-size: 12px; color: white;}
.btn-green { background: #28a745; } .btn-orange { background: #ffc107; color: #212529; } .btn-red { background: #dc3545; }
.form-group { margin-bottom: 12px; }
.form-group label { display: block; margin-bottom: 4px; font-size: 13px;}
.form-group input, .form-group select { width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
</style>
</head>
<body>
<div class="header">
<h2>SmartCanteen Admin Portal</h2>
<a href="auth.php?action=logout" style="color:#ffc107; text-decoration:none;">Logout</a>
</div>

<div class="container">
<div>
<div class="box">
<h3>Live Customer Orders</h3>
<table class="order-table">
<thead>
<tr>
<th>Collection Token</th>
<th>Customer Name</th>
<th>Restaurant</th>
<th>Dish Item</th>
<th>Qty</th>
<th>Total Value</th>
<th>Current Status</th>
<th>Counter Action</th>
</tr>
</thead>
<tbody>
<?php foreach($orders as $order): ?>
<tr>
<td>
<span style="background: #212529; color: #ffc107; padding: 6px 12px; border-radius: 4px; font-weight: bold; font-family: monospace; font-size: 16px; letter-spacing: 1px;">
<?php echo $order['token_number']; ?>
</span>
</td>
<td><?php echo htmlspecialchars($order['name']); ?></td>
<td><strong><?php echo htmlspecialchars($order['restaurant_name']); ?></strong></td>
<td><?php echo htmlspecialchars($order['dish_name']); ?></td>
<td><?php echo $order['quantity']; ?></td>
<td>₹<?php echo number_format($order['price'] * $order['quantity'], 2); ?></td>
<td>
<span class="status-badge status-<?php echo $order['status']; ?>">
<?php echo ($order['status'] == 'Pending') ? 'Needs Cooking' : 'Picked Up'; ?>
</span>
</td>
<td>
<?php if($order['status'] === 'Pending'): ?>
<form action="canteen.php" method="POST" style="margin: 0;">
<input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
<button type="submit" class="btn btn-green">Hand Over Food</button>
</form>
<?php else: ?>
<span style="color: #6c757d;">Served</span>
<?php endif; ?>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>

<div class="box">
<h3>Active Food Inventory Status</h3>
<table>
<thead>
<tr><th>Dish Name</th><th>Restaurant</th><th>Price</th><th>Category</th><th>Availability</th><th>Actions</th></tr>
</thead>
<tbody>
<?php foreach($menu_items as $item): ?>
<tr>
<td><strong><?php echo htmlspecialchars($item['dish_name']); ?></strong></td>
<td><?php echo htmlspecialchars($item['restaurant_name']); ?></td>
<td>₹<?php echo number_format($item['price'], 2); ?></td>
<td><?php echo $item['category']; ?></td>
<td><?php echo ($item['is_available'] == 1) ? '<span style="color:green;">In Stock</span>' : '<span style="color:red;">Out of Stock</span>'; ?></td>
<td>
<a href="canteen.php?toggle_id=<?php echo $item['id']; ?>&current_state=<?php echo $item['is_available']; ?>" class="btn btn-orange">Toggle Availability</a>
<a href="canteen.php?delete_id=<?php echo $item['id']; ?>" class="btn btn-red" onclick="return confirm('Purge item from whole application?')">Remove</a>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</div>

<div>
<div class="box">
<h3>Add New Restaurant Outlet</h3>
<form action="canteen.php?admin_act=add_restaurant" method="POST">
<div class="form-group">
<label>Restaurant Name</label>
<input type="text" name="new_restaurant_name" placeholder="e.g., Snack Point / South Counter" required>
</div>
<button type="submit" class="btn btn-green" style="width:100%; padding:10px; font-weight:bold;">Create Restaurant</button>
</form>
</div>

<div class="box">
<h3>Add New Indian Dish</h3>
<form action="canteen.php?admin_act=add_item" method="POST">
<div class="form-group">
<label>Dish Name</label>
<input type="text" name="dish_name" placeholder="e.g., Idli Vada / Chole Bhature" required>
</div>
<div class="form-group">
<label>Restaurant Location</label>
<select name="restaurant_name">
<?php foreach($restaurant_list as $res): ?>
<option value="<?php echo htmlspecialchars($res['restaurant_name']); ?>">
<?php echo htmlspecialchars($res['restaurant_name']); ?>
</option>
<?php endforeach; ?>
</select>
</div>
<div class="form-group">
<label>Price (₹)</label>
<input type="number" step="0.01" name="price" placeholder="INR Amount" required>
</div>
<div class="form-group">
<label>Dietary Category</label>
<select name="category">
<option value="Veg">Veg</option>
<option value="Non-Veg">Non-Veg</option>
</select>
</div>
<button type="submit" class="btn btn-green" style="width:100%; padding:10px; font-weight:bold;">Publish to Application</button>
</form>
</div>
</div>
</div>
</body>
</html>
