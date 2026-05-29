<?php
require_once 'config.php';
session_start();
if (!isset($_SESSION["loggedin"])) { header("location: index.html"); exit; }

// 1. Fetch all restaurants currently initialized in the DB
$sql_res = "SELECT restaurant_name FROM restaurants ORDER BY restaurant_name ASC";
$res_stmt = $pdo->query($sql_res);
$restaurants_db = $res_stmt->fetchAll(PDO::FETCH_COLUMN);

// Initialize categories dynamically based on database entries
$restaurants = [];
foreach($restaurants_db as $name) {
    $restaurants[$name] = [];
}

// 2. Fetch all active food items currently available in stock
$sql_menu = "SELECT id, dish_name, restaurant_name, price, category FROM menu WHERE is_available = 1";
$menu_stmt = $pdo->query($sql_menu);
$all_items = $menu_stmt->fetchAll(PDO::FETCH_ASSOC);

// Map available food rows into their assigned restaurant arrays
foreach ($all_items as $item) {
    if (isset($restaurants[$item['restaurant_name']])) {
        $restaurants[$item['restaurant_name']][] = $item;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>SmartCanteen - Campus Outlets</title>
<style>
body { font-family: Arial, sans-serif; margin: 0; background: #fafafa; }
.navbar { background: #0056b3; padding: 15px; color: white; display: flex; justify-content: space-between; align-items: center; }
.navbar a { color: white; text-decoration: none; margin-left: 20px; }
.container { max-width: 1000px; margin: 30px auto; padding: 0 20px; }
.restaurant-section { background: white; padding: 20px; margin-bottom: 20px; border-radius: 6px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
.menu-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 15px; margin-top: 15px; }
.menu-item { border: 1px solid #eee; padding: 15px; border-radius: 4px; text-align: center; position: relative; }
.badge { position: absolute; top: 10px; right: 10px; padding: 2px 6px; font-size: 11px; border-radius: 3px; color: white;}
.badge.Veg { background: #28a745; } .badge.Non-Veg { background: #dc3545; }
.add-btn { background: #ffc107; color: #212529; border: none; padding: 8px 12px; border-radius: 4px; cursor: pointer; font-weight: bold; width: 100%; }
</style>
</head>
<body>
<div class="navbar">
<span>Welcome to Campus Dining, <?php echo htmlspecialchars($_SESSION["name"]); ?></span>
<div>
<a href="restaurant.php">Restaurants</a>
<a href="cart.php">My Cart</a>
<a href="dashboard.php">Dashboard</a>
<a href="auth.php?action=logout">Logout</a>
</div>
</div>

<div class="container">
<h2>Available Hot Food Outlets</h2>

<?php foreach ($restaurants as $res_name => $dishes): ?>
<div class="restaurant-section">
<h3><?php echo htmlspecialchars($res_name); ?></h3>
<div class="menu-grid">
<?php if (count($dishes) > 0): ?>
<?php foreach ($dishes as $dish): ?>
<div class="menu-item">
<span class="badge <?php echo $dish['category']; ?>"><?php echo $dish['category']; ?></span>
<h4 style="margin: 10px 0 5px 0;"><?php echo htmlspecialchars($dish['dish_name']); ?></h4>
<p style="color:#28a745; font-weight:bold; margin-bottom:15px;">₹<?php echo number_format($dish['price'], 2); ?></p>
<button class="add-btn" onclick="addToCart('<?php echo addslashes($dish['dish_name']); ?>', '<?php echo htmlspecialchars($res_name); ?>', <?php echo $dish['price']; ?>)">Add Item</button>
</div>
<?php endforeach; ?>
<?php else: ?>
<p style="color:#888; font-style:italic;">No meals currently serving from this location.</p>
<?php endif; ?>
</div>
</div>
<?php endforeach; ?>
</div>

<script>
function addToCart(dishName, restaurantName, price) {
    let formData = new FormData();
    formData.append('dish_name', dishName);
    formData.append('restaurant_name', restaurantName);
    formData.append('price', price);

    fetch('cart_actions.php?action=add', { method: 'POST', body: formData })
    .then(response => response.json())
    .then(data => { if(data.status === 'success') alert(dishName + " added to your cart!"); });
}
</script>
</body>
</html>
