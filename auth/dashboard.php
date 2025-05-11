<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}
?>

<h2>Dashboard</h2>
<p>Welcome, <?php echo $_SESSION['user']['name']; ?>!</p>
<p>Your role: <?php echo $_SESSION['user']['role']; ?></p>

<p><a href="logout.php">Logout</a></p>
