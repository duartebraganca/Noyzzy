<?php
session_start();

// Ensure user is logged in and is a musician
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'musician') {
    header("Location: homepage.php?error=unauthorized");
    exit();
}

$pdo = new PDO('sqlite:../database/database.db');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $genreId = intval($_POST['genre_id'] ?? 0);
    $pricePerHour = floatval($_POST['price_per_hour'] ?? 0);
    $minDuration = intval($_POST['min_duration'] ?? 0);
    $maxDuration = intval($_POST['max_duration'] ?? 0);
    $mentionedUsernames = array_map('trim', explode(',', $_POST['mentioned_users'] ?? ''));
    $userId = $_SESSION['user']['id'];
    $serviceId = $_POST['service_id'] ?? null;

    // Validate required fields
    if (!$title || !$description || !$genreId || $pricePerHour <= 0 || $minDuration <= 0 || $maxDuration <= 0) {
        echo "Please fill in all required fields with valid values.";
        exit();
    }

    // Handle file upload
    $uploadDir = '../uploads/service_media/';
    $mediaPath = null;

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    if (!empty($_FILES['media']['name']) && $_FILES['media']['error'] === UPLOAD_ERR_OK) {
        $safeFilename = uniqid() . "_" . basename($_FILES['media']['name']);
        $targetFile = $uploadDir . $safeFilename;

        if (move_uploaded_file($_FILES['media']['tmp_name'], $targetFile)) {
            $mediaPath = $targetFile;
        } else {
            echo "Failed to upload media.";
            exit();
        }
    }

    if ($serviceId) {
        // Update the existing service
        $stmt = $pdo->prepare("
            UPDATE services
            SET title = ?, description = ?, genre_id = ?, price_per_hour = ?, min_duration_minutes = ?, max_duration_minutes = ?, media_path = COALESCE(?, media_path)
            WHERE id = ?
        ");
        $stmt->execute([$title, $description, $genreId, $pricePerHour, $minDuration, $maxDuration, $mediaPath, $serviceId]);

        // Update mentioned musicians
        $stmt = $pdo->prepare("DELETE FROM service_musicians WHERE service_id = ?");
        $stmt->execute([$serviceId]);

        $stmt = $pdo->prepare("INSERT INTO service_musicians (service_id, musician_id) VALUES (?, ?)");
        $stmt->execute([$serviceId, $userId]);

        foreach ($mentionedUsernames as $username) {
            if ($username === '') continue;
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND role = 'musician'");
            $stmt->execute([$username]);
            $mentionedUser = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($mentionedUser) {
                $stmt = $pdo->prepare("INSERT OR IGNORE INTO service_musicians (service_id, musician_id) VALUES (?, ?)");
                $stmt->execute([$serviceId, $mentionedUser['id']]);
            }
        }

        header("Location: service.php?id=$serviceId&success=service_updated");
        exit();
    } else {
        // Create a new service
        $stmt = $pdo->prepare("
            INSERT INTO services (title, description, genre_id, price_per_hour, min_duration_minutes, max_duration_minutes, created_at, media_path)
            VALUES (?, ?, ?, ?, ?, ?, datetime('now'), ?)
        ");
        $stmt->execute([$title, $description, $genreId, $pricePerHour, $minDuration, $maxDuration, $mediaPath]);
        $serviceId = $pdo->lastInsertId();

        // Link the current user to the service
        $stmt = $pdo->prepare("INSERT INTO service_musicians (service_id, musician_id) VALUES (?, ?)");
        $stmt->execute([$serviceId, $userId]);

        // Link mentioned musicians to the service
        foreach ($mentionedUsernames as $username) {
            if ($username === '') continue;
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND role = 'musician'");
            $stmt->execute([$username]);
            $mentionedUser = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($mentionedUser) {
                $stmt = $pdo->prepare("INSERT OR IGNORE INTO service_musicians (service_id, musician_id) VALUES (?, ?)");
                $stmt->execute([$serviceId, $mentionedUser['id']]);
            }
        }

        header("Location: homepage.php?success=service_created");
        exit();
    }
}
?> 