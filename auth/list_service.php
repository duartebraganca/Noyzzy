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
</head>
<body>
    <h1><?= $serviceId ? 'Edit Service' : 'List a New Service' ?></h1>
    <form method="POST" enctype="multipart/form-data">
        <label for="title">Service Title:</label>
        <input type="text" name="title" id="title" value="<?= htmlspecialchars($service['title'] ?? '') ?>" required><br>

        <label for="description">Description:</label>
        <textarea name="description" id="description" required><?= htmlspecialchars($service['description'] ?? '') ?></textarea><br>

        <label for="genre">Music Genre:</label>
        <select name="genre_id" id="genre" required>
            <option value="">Select a Genre</option>
            <?php foreach ($genres as $genre): ?>
                <option value="<?= htmlspecialchars($genre['id']) ?>" <?= isset($service['genre_id']) && $service['genre_id'] == $genre['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($genre['name']) ?>
                </option>
            <?php endforeach; ?>
        </select><br>

        <label for="price_per_hour">Hourly Rate (€):</label>
        <input type="number" step="0.01" name="price_per_hour" id="price_per_hour" value="<?= htmlspecialchars($service['price_per_hour'] ?? '') ?>" required><br>

        <label for="min_duration">Minimum Booking (min):</label>
        <input type="number" name="min_duration" id="min_duration" value="<?= htmlspecialchars($service['min_duration_minutes'] ?? '') ?>" required><br>

        <label for="max_duration">Maximum Booking (min):</label>
        <input type="number" name="max_duration" id="max_duration" value="<?= htmlspecialchars($service['max_duration_minutes'] ?? '') ?>" required><br>

        <label for="musician_search">Add Other Musicians:</label>
        <input type="text" id="musician_search" placeholder="Search username...">
        <div id="musician_suggestions" style="border:1px solid #ccc; display:none; position:absolute; background:white; z-index:10;"></div>
        <button type="button" id="add_musician_btn">Add</button>
        <ul id="musician_list"></ul>
        <input type="hidden" name="mentioned_users" id="mentioned_users" value="<?= htmlspecialchars($service['musician_usernames'] ?? '') ?>"><br>

        <label for="media">Upload a Sample (Image/Video):</label>
        <input type="file" name="media" id="media" accept="image/*,video/*"><br>

        <button type="submit"><?= $serviceId ? 'Update Service' : 'Publish Service' ?></button>
    </form>
    <div>
        <a href="homepage.php">
            <button type="button">Home Page</button>
        </a>
    </div>   
    <script>
        // Pass initial mentioned usernames from PHP to JS
        window.initialMentionedUsernames = <?= json_encode(array_filter(explode(',', $service['musician_usernames'] ?? ''))) ?>;
    </script>
    <script src="username_search.js"></script>
    <script src="musician_search.js"></script>
    <script>
        window.mentionedUsernames = Array.isArray(window.initialMentionedUsernames) ? window.initialMentionedUsernames : [];

        function renderList() {
            const musicianList = document.getElementById('musician_list');
            musicianList.innerHTML = '';
            window.mentionedUsernames.forEach(username => {
                const li = document.createElement('li');
                li.textContent = username + ' ';
                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.textContent = 'Remove';
                removeBtn.onclick = () => {
                    window.mentionedUsernames = window.mentionedUsernames.filter(u => u !== username);
                    updateHiddenInput();
                    renderList();
                };
                li.appendChild(removeBtn);
                musicianList.appendChild(li);
            });
        }

        function updateHiddenInput() {
            document.getElementById('mentioned_users').value = window.mentionedUsernames.join(',');
        }

        // Initial render
        renderList();
    </script>
    <script>
        setupUsernameSearch(
            'musician_search',
            'musician_suggestions',
            null,
            {
                role: 'musician',
                onSelect: function(username) {
                    // Add username to your mentionedUsernames array and update the list as before
                    if (!window.mentionedUsernames) window.mentionedUsernames = [];
                    if (!window.mentionedUsernames.includes(username)) {
                        window.mentionedUsernames.push(username);
                        // updateHiddenInput and renderList logic here
                        if (typeof updateHiddenInput === 'function') updateHiddenInput();
                        if (typeof renderList === 'function') renderList();
                    }
                    document.getElementById('musician_search').value = '';
                }
            }
        );
        document.getElementById('add_musician_btn').onclick = function () {
            const username = document.getElementById('musician_search').value.trim();
            if (!username || (window.mentionedUsernames && window.mentionedUsernames.includes(username))) return;
            // Check if username is a valid musician
            fetch('search_usernames.php?q=' + encodeURIComponent(username) + '&role=musician')
                .then(res => res.json())
                .then(data => {
                    if (data.includes(username)) {
                        if (!window.mentionedUsernames) window.mentionedUsernames = [];
                        window.mentionedUsernames.push(username);
                        if (typeof updateHiddenInput === 'function') updateHiddenInput();
                        if (typeof renderList === 'function') renderList();
                        document.getElementById('musician_search').value = '';
                    } else {
                        alert('No musician found with that username.');
                    }
                });
        };
    </script>
</body>
</html>
