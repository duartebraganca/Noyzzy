<?php

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $pdo = new PDO('sqlite:../database/database.db');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $name = $_POST['name'];
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];

    $stmt = $pdo->prepare("INSERT INTO users (name, username, email, password_hash, role) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$name, $username, $email, $password, $role]);

    header("Location: login.php");
    exit();
}

?>

<!DOCTYPE html>
<h2>Register</h2>
<form method="POST" action="register.php">
    Name: <input type="text" name="name" required><br>
    Username: <input type="text" name="username" required><br>
    Email: <input type="email" name="email" required><br>
    Password: <input type="password" name="password" required><br>
    Role:
    <select name="role">
        <option value="client">Client</option>
        <option value="musician">Musician</option>
        <option value="admin">Admin</option>
    </select><br>
    <button type="submit">Register</button>
</form>
<p>Already registered? <a href="login.php">Login here</a></p>