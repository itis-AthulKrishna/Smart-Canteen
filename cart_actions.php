<?php
// cart_actions.php
require_once 'config.php';
session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    echo json_encode(["status" => "unauthorized"]);
    exit;
}

$user_id = $_SESSION["id"];
$action = $_GET['action'] ?? '';

if ($action == 'add' && $_SERVER["REQUEST_METHOD"] == "POST") {
    $dish = $_POST['dish_name'];
    $restaurant = $_POST['restaurant_name'];
    $price = $_POST['price'];

    $sql = "INSERT INTO cart (user_id, dish_name, restaurant_name, price) VALUES (:uid, :dish, :rest, :price)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['uid' => $user_id, 'dish' => $dish, 'rest' => $restaurant, 'price' => $price]);
    echo json_encode(["status" => "success"]);
    exit;
}

if ($action == 'remove' && $_SERVER["REQUEST_METHOD"] == "POST") {
    $cart_id = $_POST['cart_id'];
    $sql = "DELETE FROM cart WHERE id = :cid AND user_id = :uid";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['cid' => $cart_id, 'uid' => $user_id]);
    header("location: cart.php");
    exit;
}

// ROUTE 1: Compute cart sum and push user to the payment module
if ($action == 'checkout') {
    $sql_sum = "SELECT SUM(price * quantity) as total FROM cart WHERE user_id = :uid";
    $stmt_sum = $pdo->prepare($sql_sum);
    $stmt_sum->execute(['uid' => $user_id]);
    $result = $stmt_sum->fetch();
    
    if ($result && $result['total'] > 0) {
        header("location: payment.php?total=" . $result['total']);
    } else {
        header("location: cart.php?error=empty_cart");
    }
    exit;
}

// ROUTE 2: Executed ONLY when card or UPI entries are approved in payment.php
if ($action == 'process_payment' && $_SERVER["REQUEST_METHOD"] == "POST") {
    $sql_fetch = "SELECT dish_name, restaurant_name, price, quantity FROM cart WHERE user_id = :uid";
    $stmt_fetch = $pdo->prepare($sql_fetch);
    $stmt_fetch->execute(['uid' => $user_id]);
    $items = $stmt_fetch->fetchAll();

    if (count($items) > 0) {
        // Generate a random secure 4-digit food collection identification token (1000 - 9999)
        $secure_counter_token = rand(1000, 9999);

        $sql_insert = "INSERT INTO placed_orders (user_id, dish_name, restaurant_name, price, quantity, status, token_number) VALUES (:uid, :dish, :rest, :price, :qty, 'Pending', :token)";
        $stmt_insert = $pdo->prepare($sql_insert);

        foreach ($items as $item) {
            $stmt_insert->execute([
                'uid' => $user_id,
                'dish' => $item['dish_name'],
                'rest' => $item['restaurant_name'],
                'price' => $item['price'],
                'qty' => $item['quantity'],
                'token' => $secure_counter_token
            ]);
        }

        // Wipe active session cart clean post-payment
        $sql_clean = "DELETE FROM cart WHERE user_id = :uid";
        $pdo->prepare($sql_clean)->execute(['uid' => $user_id]);

        header("location: dashboard.php?msg=order_success&your_token=" . $secure_counter_token);
    } else {
        header("location: cart.php?error=empty_cart");
    }
    exit;
}
?>
