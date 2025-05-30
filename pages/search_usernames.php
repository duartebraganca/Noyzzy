<?php
if (!isset($_GET['q'])) {
    echo json_encode([]);
    exit();
}
$q = trim($_GET['q']);
$pdo = new PDO('sqlite:../database/database.db');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$stmt = $pdo->prepare("SELECT username FROM users WHERE username LIKE ? LIMIT 10");
$stmt->execute([$q . '%']);
$usernames = $stmt->fetchAll(PDO::FETCH_COLUMN);
echo json_encode($usernames);