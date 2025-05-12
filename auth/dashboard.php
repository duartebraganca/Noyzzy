<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

include 'templates/dashboard.html';
$content = ob_get_clean();

echo str_replace(['{{name}}', '{{role}}'], [$user['name'], $user['role']], $content);

?>

<!DOCTYPE html>
<h2>Dashboard</h2>
<p>Welcome, {{name}}!</p>
<p>Your role: {{role}}</p>
<p><a href="logout.php">Logout</a></p>
