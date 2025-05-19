<?php
session_start();

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'musician') {
    header("Location: homepage.php?error=unauthorized");
    exit();
}

$pdo = new PDO('sqlite:../database/database.db');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $genre = trim($_POST['genre'] ?? '');
    $pricePerHour = floatval($_POST['price_per_hour'] ?? 0);
    $minDuration = intval($_POST['min_duration'] ?? 0);
    $maxDuration = intval($_POST['max_duration'] ?? 0);
    $mentionedUsernames = array_map('trim', explode(',', $_POST['mentioned_users'] ?? ''));
    $userId = $_SESSION['user']['id'];

    if (!$title || !$description || !$genre || $pricePerHour <= 0 || $minDuration <= 0 || $maxDuration <= 0) {
        echo "Please fill in all required fields with valid values.";
        exit();
    }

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

    $stmt = $pdo->prepare("INSERT INTO services (title, description, genre, price_per_hour, min_duration_minutes, max_duration_minutes, created_at, available, media_path) VALUES (?, ?, ?, ?, ?, ?, datetime('now'), 1, ?)");
    $stmt->execute([$title, $description, $genre, $pricePerHour, $minDuration, $maxDuration, $mediaPath]);
    $serviceId = $pdo->lastInsertId();

    // Link current user
    $stmt = $pdo->prepare("INSERT INTO service_musicians (service_id, musician_id) VALUES (?, ?)");
    $stmt->execute([$serviceId, $userId]);

    // Link mentioned users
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>List Your Service</title>
</head>
<body>
    <h1>List a New Music Service</h1>
    <form method="POST" enctype="multipart/form-data">
        <label for="title">Service Title:</label>
        <input type="text" name="title" id="title" required><br>

        <label for="description">Description:</label>
        <textarea name="description" id="description" required></textarea><br>

        <label for="genre">Music Genre:</label>
        <input type="text" name="genre" id="genre" required><br>

        <label for="price_per_hour">Hourly Rate (€):</label>
        <input type="number" step="0.01" name="price_per_hour" id="price_per_hour" required><br>

        <label for="min_duration">Minimum Booking (min):</label>
        <input type="number" name="min_duration" id="min_duration" required><br>

        <label for="max_duration">Maximum Booking (min):</label>
        <input type="number" name="max_duration" id="max_duration" required><br>

        <label for="mentioned_users">Mention Other Musicians (comma-separated usernames):</label>
        <input type="text" name="mentioned_users" id="mentioned_users"><br>

        <label for="media">Upload a Sample (Image/Video):</label>
        <input type="file" name="media" id="media" accept="image/*,video/*"><br>

        <button type="submit">Publish Service</button>
    </form>
</body>
</html>
