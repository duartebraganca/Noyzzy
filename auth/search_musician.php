<?php
if (!isset($_GET['username'])) {
    echo json_encode(['valid' => false]);
    exit();
}
$username = trim($_GET['username']);
$pdo = new PDO('sqlite:../database/database.db');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND role = 'musician'");
$stmt->execute([$username]);
echo json_encode(['valid' => (bool)$stmt->fetchColumn()]);