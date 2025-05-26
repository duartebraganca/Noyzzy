<?php
session_start();

// Ensure user is logged in and is a musician
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'musician') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$pdo = new PDO('sqlite:../database/database.db');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

if (!isset($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Service ID is required']);
    exit();
}

$serviceId = $_GET['id'];
$userId = $_SESSION['user']['id'];

// Get service details
$stmt = $pdo->prepare("
    SELECT s.*, g.name as genre_name
    FROM services s
    JOIN genres g ON s.genre_id = g.id
    WHERE s.id = ? AND EXISTS (
        SELECT 1 FROM service_musicians sm 
        WHERE sm.service_id = s.id AND sm.musician_id = ?
    )
");
$stmt->execute([$serviceId, $userId]);
$service = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$service) {
    http_response_code(404);
    echo json_encode(['error' => 'Service not found or unauthorized']);
    exit();
}

// Get musicians associated with the service
$stmt = $pdo->prepare("
    SELECT u.username
    FROM service_musicians sm
    JOIN users u ON sm.musician_id = u.id
    WHERE sm.service_id = ?
");
$stmt->execute([$serviceId]);
$musicians = $stmt->fetchAll(PDO::FETCH_ASSOC);

$service['musicians'] = $musicians;

header('Content-Type: application/json');
echo json_encode($service);
?> 