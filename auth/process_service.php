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
    // Debug: Print all POST data
    error_log("POST data: " . print_r($_POST, true));
    
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $genreId = intval($_POST['genre_id'] ?? 0);
    $pricePerHour = floatval($_POST['price_per_hour'] ?? 0);
    $minDuration = intval($_POST['min_duration_minutes'] ?? 0);
    $maxDuration = intval($_POST['max_duration_minutes'] ?? 0);
    $mentionedUsernames = array_map('trim', explode(',', $_POST['mentioned_users'] ?? ''));
    $userId = $_SESSION['user']['id'];
    $serviceId = $_POST['service_id'] ?? null;

    // Debug: Print processed values
    error_log("Processed values:");
    error_log("Title: $title");
    error_log("Description: $description");
    error_log("Genre ID: $genreId");
    error_log("Price per hour: $pricePerHour");
    error_log("Min duration: $minDuration");
    error_log("Max duration: $maxDuration");

    // Validate required fields
    if (empty($title) || empty($description) || $genreId <= 0 || $pricePerHour <= 0 || $minDuration <= 0 || $maxDuration <= 0) {
        $error = "Please fill in all required fields with valid values.";
        error_log("Validation error: $error");
        header("Location: homepage.php?error=" . urlencode($error));
        exit();
    }

    // Validate duration values
    if ($minDuration >= $maxDuration) {
        $error = "Minimum booking duration must be less than maximum booking duration.";
        error_log("Validation error: $error");
        header("Location: homepage.php?error=" . urlencode($error));
        exit();
    }

    // Start transaction
    $pdo->beginTransaction();

    try {
        // Handle file upload
        $mediaPath = null;
        if (isset($_FILES['media']) && $_FILES['media']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../uploads/';
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $fileExtension = strtolower(pathinfo($_FILES['media']['name'], PATHINFO_EXTENSION));
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'mp4', 'mov'];

            if (!in_array($fileExtension, $allowedExtensions)) {
                throw new Exception("Invalid file type. Allowed types: " . implode(', ', $allowedExtensions));
            }

            $fileName = uniqid() . '.' . $fileExtension;
            $targetPath = $uploadDir . $fileName;

            if (!move_uploaded_file($_FILES['media']['tmp_name'], $targetPath)) {
                throw new Exception("Failed to upload file.");
            }

            $mediaPath = 'uploads/' . $fileName;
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

            $pdo->commit();
            header("Location: service.php?id=$serviceId&success=service_updated");
            exit();
        } else {
            // Create a new service
            $stmt = $pdo->prepare("
                INSERT INTO services (title, description, genre_id, price_per_hour, min_duration_minutes, max_duration_minutes, created_at, media_path, available)
                VALUES (?, ?, ?, ?, ?, ?, datetime('now'), ?, TRUE)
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

            $pdo->commit();
            header("Location: homepage.php?success=service_created");
            exit();
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Error in process_service.php: " . $e->getMessage());
        header("Location: homepage.php?error=" . urlencode("An error occurred while processing your request."));
        exit();
    }
}
?> 