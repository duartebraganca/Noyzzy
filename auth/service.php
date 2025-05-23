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

// Handle review submission
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['submit_review']) &&
    isset($_SESSION['user'])
) {
    $rating = max(1, min(5, (int)$_POST['rating']));
    $comment = trim($_POST['comment']);
    $clientId = $_SESSION['user']['id'];

    // Check if review exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM reviews WHERE service_id = ? AND client_id = ?");
    $stmt->execute([$serviceId, $clientId]);
    if ($stmt->fetchColumn() == 0) {
        // Insert new review
        $stmt = $pdo->prepare("INSERT INTO reviews (service_id, client_id, rating, comment) VALUES (?, ?, ?, ?)");
        $stmt->execute([$serviceId, $clientId, $rating, $comment]);
    } else {
        // Update existing review
        $stmt = $pdo->prepare("UPDATE reviews SET rating = ?, comment = ?, created_at = CURRENT_TIMESTAMP WHERE service_id = ? AND client_id = ?");
        $stmt->execute([$rating, $comment, $serviceId, $clientId]);
    }
    header("Location: service.php?id=" . urlencode($serviceId));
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

// Fetch the current user's review for this service (if logged in)
$userReview = null;
if (isset($_SESSION['user'])) {
    $clientId = $_SESSION['user']['id'];
    $stmt = $pdo->prepare("SELECT * FROM reviews WHERE service_id = ? AND client_id = ?");
    $stmt->execute([$serviceId, $clientId]);
    $userReview = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($service['title']) ?> - Service Details</title>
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
        <div>
            <a href="list_service.php?id=<?= htmlspecialchars($serviceId) ?>">
                <button type="button">Edit Service</button>
            </a>
        </div>
        <form method="POST" action="">
            <button type="submit" name="delete_service" style="color: red;">Delete Service</button>
        </form>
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

    <!-- Review Form -->
    <?php if (isset($_SESSION['user'])): ?>
        <h2><?= $userReview ? 'Edit Your Review' : 'Write a Review' ?></h2>
        <?php if (!empty($reviewError)): ?>
            <p style="color:red;"><?= htmlspecialchars($reviewError) ?></p>
        <?php endif; ?>
        <form method="POST" action="">
            <label for="rating">Rating (1-5):</label>
            <input type="number" name="rating" id="rating" min="1" max="5"
                   value="<?= htmlspecialchars($userReview['rating'] ?? '') ?>" required><br>
            <label for="comment">Comment:</label><br>
            <textarea name="comment" id="comment" rows="3" cols="40" required><?= htmlspecialchars($userReview['comment'] ?? '') ?></textarea><br>
            <button type="submit" name="submit_review"><?= $userReview ? 'Update Review' : 'Submit Review' ?></button>
        </form>
    <?php endif; ?>
</body>
</html>