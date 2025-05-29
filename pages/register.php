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
<html>
<head>
    <link rel="stylesheet" href="../assets/css/login_reg.css">
    <title>Register</title>
</head>
<body>
<div class="container">
    <div class="left-panel">
        <img src="../uploads/rock_on.png" alt="Rock On Image">
    </div>
    <div class="right-panel">
        <h2>Get Groovy!</h2>
        <form method="POST" action="register.php">
            <input type="text" name="name" placeholder="Enter your Full Name" required>
            <input type="text" name="username" placeholder="Enter your Username" required>
            <input type="email" name="email" placeholder="Enter your Email" required>
            <input type="password" name="password" placeholder="Enter your Password" required>
            <select name="role" required>
                <option value="">Select Role</option>
                <option value="client">Client</option>
                <option value="musician">Musician</option>
                <option value="admin">Admin</option>
            </select>
            <button type="submit">Create Account</button>
        </form>
        <p>Already registered? <a href="login.php">Login here</a></p>
    </div>
</div>
</body>
</html>