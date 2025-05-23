<?php
session_start();

// Ensure user is logged in and is a musician
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'musician') {
    header("Location: homepage.php?error=unauthorized");
    exit();
}

$pdo = new PDO('sqlite:../database/database.db');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Fetch genres from the database
$stmt = $pdo->query("SELECT id, name FROM genres ORDER BY name ASC");
$genres = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Check if editing an existing service
$serviceId = $_GET['id'] ?? null;
$service = null;

if ($serviceId) {
    // Fetch the existing service details
    $stmt = $pdo->prepare("
        SELECT s.*, 
               GROUP_CONCAT(u.username) AS musician_usernames,
               GROUP_CONCAT(sm.musician_id) AS musician_ids
        FROM services s
        LEFT JOIN service_musicians sm ON s.id = sm.service_id
        LEFT JOIN users u ON sm.musician_id = u.id
        WHERE s.id = ?
        GROUP BY s.id
    ");
    $stmt->execute([$serviceId]);
    $service = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$service) {
        echo "Service not found.";
        exit();
    }

    // Ensure the logged-in user is one of the authors
    $loggedInUserId = $_SESSION['user']['id'];
    $musicianIds = explode(',', $service['musician_ids'] ?? '');
    if (!in_array($loggedInUserId, $musicianIds)) {
        echo "You are not authorized to edit this service.";
        exit();
    }
}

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

    // Validate required fields
    if (!$title || !$description || !$genreId || $pricePerHour <= 0 || $minDuration <= 0 || $maxDuration <= 0) {
        echo "Please fill in all required fields with valid values.";
        exit();
    }

    // Handle file upload
    $uploadDir = '../uploads/service_media/';
    $mediaPath = $service['media_path'] ?? null;

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true); // Create the upload directory if it doesn't exist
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
            SET title = ?, description = ?, genre_id = ?, price_per_hour = ?, min_duration_minutes = ?, max_duration_minutes = ?, media_path = ?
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



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= $serviceId ? 'Edit Service' : 'List a New Service' ?></title>
    <link rel="stylesheet" href="/styles/list_service.css">
</head>
<body>
    <form method="POST" enctype="multipart/form-data" class="service-form">
  <h1><?= $serviceId ? 'Edit Service' : 'List a New Service' ?></h1>
  <div class="form-columns">
    <div class="form-col">
      <label for="title">Service Title:</label>
      <input type="text" name="title" id="title" value="<?= htmlspecialchars($service['title'] ?? '') ?>" required>

      <label for="description">Description:</label>
      <textarea name="description" id="description" required><?= htmlspecialchars($service['description'] ?? '') ?></textarea>

      <label for="genre">Music Genre:</label>
      <select name="genre_id" id="genre" required>
        <option value="">Select a Genre</option>
        <?php foreach ($genres as $genre): ?>
          <option value="<?= htmlspecialchars($genre['id']) ?>" <?= isset($service['genre_id']) && $service['genre_id'] == $genre['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($genre['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <label for="price_per_hour">Hourly Rate (€):</label>
      <input type="number" step="0.01" name="price_per_hour" id="price_per_hour" value="<?= htmlspecialchars($service['price_per_hour'] ?? '') ?>" required>
    </div>
    <div class="form-col">
      <label for="min_duration">Minimum Booking (min):</label>
      <input type="number" name="min_duration" id="min_duration" value="<?= htmlspecialchars($service['min_duration_minutes'] ?? '') ?>" required>

      <label for="max_duration">Maximum Booking (min):</label>
      <input type="number" name="max_duration" id="max_duration" value="<?= htmlspecialchars($service['max_duration_minutes'] ?? '') ?>" required>

      <label for="musician_search">Add Other Musicians:</label>
      <div style="display: flex; align-items: center;">
        <input type="text" id="musician_search" placeholder="Search username...">
        <button type="button" id="add_musician_btn">Add</button>
      </div>
      <ul id="musician_list"></ul>
      <input type="hidden" name="mentioned_users" id="mentioned_users" value="<?= htmlspecialchars($service['musician_usernames'] ?? '') ?>">

      <label for="media">Upload a Sample (Image/Video):</label>
      <input type="file" name="media" id="media" accept="image/*,video/*">
    </div>
  </div>
  <div class="form-actions">
    <button type="submit"><?= $serviceId ? 'Update Service' : 'Publish Service' ?></button>
  <button type="button" onclick="window.location.href='homepage.php'">Home Page</button>
  </div>
</form>

    <!-- Initial mentioned users to pass to JS -->
    <script>
        window.initialMentionedUsernames = <?= json_encode(array_filter(explode(',', $service['musician_usernames'] ?? ''))) ?>;
    </script>
    <script src="musician_search.js"></script>
</body>
</html>

