<?php
// auth.php
require_once 'config.php';
session_start();

$action = $_GET['action'] ?? '';

if ($action == 'register' && $_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = password_hash(trim($_POST['password']), PASSWORD_DEFAULT);

    // Self-registrations defaults to standard 'student' role privileges
    $sql = "INSERT INTO users (name, email, password, role) VALUES (:name, :email, :password, 'student')";
    if ($stmt = $pdo->prepare($sql)) {
        $stmt->bindParam(':name', $name, PDO::PARAM_STR);
        $stmt->bindParam(':email', $email, PDO::PARAM_STR);
        $stmt->bindParam(':password', $password, PDO::PARAM_STR);
        
        try {
            $stmt->execute();
            header("location: index.html?msg=registered");
        } catch (PDOException $e) {
            header("location: index.html?error=email_exists");
        }
    }
}

if ($action == 'login' && $_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    
    // Fetch the security role column
    $sql = "SELECT id, name, email, password, role FROM users WHERE email = :email";
    if ($stmt = $pdo->prepare($sql)) {
        $stmt->bindParam(':email', $email, PDO::PARAM_STR);
        if ($stmt->execute()) {
            if ($stmt->rowCount() == 1) {
                if ($row = $stmt->fetch()) {
                    if (password_verify($password, $row['password'])) {
                        $_SESSION["loggedin"] = true;
                        $_SESSION["id"] = $row['id'];
                        $_SESSION["name"] = $row['name'];
                        $_SESSION["role"] = $row['role']; // Store role in active session state
                        
                        // Dashboard Destination Router based on identity
                        if ($_SESSION["role"] === 'admin') {
                            header("location: canteen.php");
                        } else {
                            header("location: dashboard.php");
                        }
                        exit;
                    }
                }
            }
        }
        header("location: index.html?error=invalid_credentials");
    }
}

if ($action == 'logout') {
    session_destroy();
    header("location: index.html");
    exit;
}
?>
