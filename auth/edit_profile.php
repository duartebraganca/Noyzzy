<?php
session_start();
$pdo = new PDO('sqlite:database/database.db');
$userId = $_SESSION['user']['id'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];

    if ($password) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET name = ?, username = ?, email = ?, password_hash = ? WHERE id = ?");
        $stmt->execute([$name, $username, $email, $password_hash, $userId]);
    } else {
        $stmt = $pdo->prepare("UPDATE users SET name = ?, username = ?, email = ? WHERE id = ?");
        $stmt->execute([$name, $username, $email, $userId]);
    }

    echo "Profile updated.";
}
?>
