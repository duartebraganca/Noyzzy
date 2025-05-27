<?php
header('Content-Type: application/json');
$pdo = new PDO('sqlite:../database/database.db');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$serviceId = $_GET['service_id'] ?? null;
if (!$serviceId) {
    echo json_encode(['booked_dates' => []]);
    exit();
}

$stmt = $pdo->prepare("SELECT event_date FROM purchases WHERE service_id = ?");
$stmt->execute([$serviceId]);
$dates = $stmt->fetchAll(PDO::FETCH_COLUMN);

echo json_encode(['booked_dates' => $dates]);