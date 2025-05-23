<?php
session_start();
$pdo = new PDO('sqlite:../database/database.db');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$serviceId = $_GET['id'] ?? null;
if (!$serviceId) {
    echo "No service specified.";
    exit();
}

// Fetch service info
$stmt = $pdo->prepare("
    SELECT s.*, 
           g.name as genre_name,
           GROUP_CONCAT(u.name || ' (' || u.username || ')', ', ') AS musician_names,
           GROUP_CONCAT(u.id) AS musician_ids
    FROM services s
    LEFT JOIN genres g ON s.genre_id = g.id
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

// Check if the logged-in user is one of the authors
$loggedInUserId = $_SESSION['user']['id'];
$isAuthor = in_array($loggedInUserId, explode(',', $service['musician_ids']));

// Handle delete request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_service']) && $isAuthor) {
    $stmt = $pdo->prepare("DELETE FROM services WHERE id = ?");
    $stmt->execute([$serviceId]);
    header("Location: homepage.php?success=service_deleted");
    exit();
}

// Fetch reviews
$stmt = $pdo->prepare("
    SELECT r.*, u.name, u.username, r.client_id
    FROM reviews r
    LEFT JOIN users u ON r.client_id = u.id
    WHERE r.service_id = ?
    ORDER BY r.created_at DESC
");
$stmt->execute([$serviceId]);
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($service['title']) ?> - Service Details</title>
    <link rel="stylesheet" href="../styles/list_service_modal.css">
</head>
<body>
    <h1><?= htmlspecialchars($service['title']) ?></h1>
    <p><strong>Description:</strong> <?= htmlspecialchars($service['description']) ?></p>
    <p><strong>Genre:</strong> <?= htmlspecialchars($service['genre_name']) ?></p>
    <p><strong>Price per Hour:</strong> €<?= htmlspecialchars($service['price_per_hour']) ?></p>
    <p><strong>Min Duration:</strong> <?= htmlspecialchars($service['min_duration_minutes']) ?> min</p>
    <p><strong>Max Duration:</strong> <?= htmlspecialchars($service['max_duration_minutes']) ?> min</p>
    <p><strong>Available:</strong> <?= $service['available'] ? 'Yes' : 'No' ?></p>
    <p><strong>Created At:</strong> <?= htmlspecialchars($service['created_at']) ?></p>
    <?php if (!empty($service['media_path'])): ?>
        <img src="<?= htmlspecialchars($service['media_path']) ?>" alt="Service Media" style="max-width: 200px; max-height: 200px;">
    <?php endif; ?>
    <?php
    $names = explode(', ', $service['musician_names']);
    $ids = explode(',', $service['musician_ids']);
    $musicians = [];
    for ($i = 0; $i < count($names); $i++) {
        if (isset($ids[$i]) && trim($names[$i]) !== '—') {
            $musicians[] = '<a href="profile.php?id=' . htmlspecialchars($ids[$i]) . '">' . htmlspecialchars($names[$i]) . '</a>';
        }
    }
    ?>
    <p><strong>Musicians:</strong> <?= $musicians ? implode(', ', $musicians) : '—' ?></p>

    <div>
        <a href="homepage.php">
            <button type="button">Home Page</button>
        </a>
    </div>  

    <!-- Edit and Delete Buttons -->
    <?php if ($isAuthor): ?>
        <div style="display: flex; gap: 10px;">
            <button type="button" id="listServiceBtn" data-service-id="<?= htmlspecialchars($serviceId) ?>">Edit Service</button>
            <form method="POST" action="" style="margin: 0;">
                <button type="submit" name="delete_service" style="color: red;">Delete Service</button>
            </form>
        </div>
    <?php endif; ?>

    <h2>Reviews</h2>
    <?php if ($reviews): ?>
        <ul>
            <?php foreach ($reviews as $review): ?>
                <li>
                    <strong>
                        <a href="profile.php?id=<?= htmlspecialchars($review['client_id']) ?>">
                            <?= htmlspecialchars($review['name'] ?? 'Unknown') ?> (<?= htmlspecialchars($review['username'] ?? '') ?>)
                        </a>
                    </strong>:
                    <span>Rating: <?= htmlspecialchars($review['rating']) ?>/5</span><br>
                    <span><?= htmlspecialchars($review['comment']) ?></span><br>
                    <small><?= htmlspecialchars($review['created_at']) ?></small>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p>No reviews yet.</p>
    <?php endif; ?>

    <!-- List Service Modal -->
    <div id="listServiceModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <form id="listServiceForm" method="POST" enctype="multipart/form-data" class="service-form">
                <h1>Edit Service</h1>
                <input type="hidden" name="service_id" id="service_id">
                <div class="form-columns">
                    <div class="form-col">
                        <label for="title">Service Title:</label>
                        <input type="text" name="title" id="title" required>

                        <label for="description">Description:</label>
                        <textarea name="description" id="description" required></textarea>

                        <label for="genre">Music Genre:</label>
                        <select name="genre_id" id="genre" required>
                            <option value="">Select a Genre</option>
                            <?php 
                            $stmt = $pdo->query("SELECT * FROM genres ORDER BY name");
                            $genres = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($genres as $genre): 
                            ?>
                                <option value="<?= htmlspecialchars($genre['id']) ?>">
                                    <?= htmlspecialchars($genre['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <label for="price_per_hour">Hourly Rate (€):</label>
                        <input type="number" step="0.01" name="price_per_hour" id="price_per_hour" required>
                    </div>
                    <div class="form-col">
                        <label for="min_duration">Minimum Booking (min):</label>
                        <input type="number" name="min_duration" id="min_duration" required>

                        <label for="max_duration">Maximum Booking (min):</label>
                        <input type="number" name="max_duration" id="max_duration" required>

                        <label for="musician_search">Add Other Musicians:</label>
                        <div style="display: flex; align-items: center;">
                            <input type="text" id="musician_search" placeholder="Search username...">
                            <button type="button" id="add_musician_btn">Add</button>
                        </div>
                        <ul id="musician_list"></ul>
                        <input type="hidden" name="mentioned_users" id="mentioned_users">

                        <label for="media">Upload a Sample (Image/Video):</label>
                        <input type="file" name="media" id="media" accept="image/*,video/*">
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit">Update Service</button>
                </div>
            </form>
        </div>
    </div>

    <script src="../java/list_service_modal.js"></script>
</body>
</html>