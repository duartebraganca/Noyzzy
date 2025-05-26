<?php
session_start();
$pdo = new PDO('sqlite:../database/database.db');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

require_once 'update_rating.php';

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



// Check if the service has any completed purchases
$hasCompletedPurchases = false;
if ($isAuthor) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM purchases WHERE service_id = ? AND status = 'completed'");
    $stmt->execute([$serviceId]);
    $hasCompletedPurchases = $stmt->fetchColumn() > 0;
}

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

    // Check if user is the buyer and service is delivered
    $stmt = $pdo->prepare("
        SELECT p.status 
        FROM purchases p 
        WHERE p.service_id = ? AND p.client_id = ?
    ");
    $stmt->execute([$serviceId, $clientId]);
    $purchase = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$purchase) {
        $reviewError = "Only the buyer can leave a review.";
    } elseif ($purchase['status'] !== 'completed') {
        $reviewError = "You can only leave a review after the service is marked as delivered.";
    } else {
        $pdo->beginTransaction();
        try {
            // Check if this user already reviewed this service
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

            // Update average rating in services table
            $stmt = $pdo->prepare("
                UPDATE services 
                SET average_rating = (
                    SELECT AVG(rating) 
                    FROM reviews 
                    WHERE service_id = ?
                )
                WHERE id = ?
            ");
            $stmt->execute([$serviceId, $serviceId]);

            $pdo->commit();
            header("Location: service.php?id=" . urlencode($serviceId));
            exit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $reviewError = "Error submitting review. Please try again.";
        }
    }
}

// Handle mark as delivered
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_delivered']) && $isAuthor && isset($_POST['purchase_id'])) {
    $purchaseId = (int)$_POST['purchase_id'];
    $stmt = $pdo->prepare("UPDATE purchases SET status = 'completed' WHERE id = ?");
    $stmt->execute([$purchaseId]);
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

// Handle mark as completed
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_completed']) && $isAuthor) {
    $stmt = $pdo->prepare("UPDATE services SET available = FALSE WHERE id = ?");
    $stmt->execute([$serviceId]);
    header("Location: service.php?id=" . urlencode($serviceId));
    exit();
}

// Handle make available
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['make_available']) && $isAuthor) {
    $stmt = $pdo->prepare("UPDATE services SET available = TRUE WHERE id = ?");
    $stmt->execute([$serviceId]);
    header("Location: service.php?id=" . urlencode($serviceId));
    exit();
}

// Only fetch if the user is an author/musician of this service
$buyers = [];
if ($isAuthor) {
    $stmt = $pdo->prepare("
        SELECT p.*, u.name, u.username
        FROM purchases p
        JOIN users u ON p.client_id = u.id
        WHERE p.service_id = ?
        ORDER BY p.purchase_date DESC
    ");
    $stmt->execute([$serviceId]);
    $buyers = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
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
        <img src="../<?= htmlspecialchars($service['media_path']) ?>" alt="Service Media" style="max-width: 200px; max-height: 200px;">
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

    <!-- Chat Buttons -->
    <div style="margin: 10px 0;">
        <?php if ($isAuthor): ?>
            <a href="service_chat_inbox.php?service_id=<?= htmlspecialchars($service['id']) ?>">
                <button type="button">View Service Chats</button>
            </a>
        <?php endif; ?>

        <?php if (isset($_SESSION['user']) && !$isAuthor): ?>
            <?php
            $musicianIds = explode(',', $service['musician_ids']);
            $mainMusicianId = $musicianIds[0];
            ?>
            <a href="chat.php?user_id=<?= htmlspecialchars($mainMusicianId) ?>&service_id=<?= htmlspecialchars($service['id']) ?>">
                <button type="button">Chat</button>
            </a>
        <?php endif; ?>
    </div>

    <!-- Edit and Delete Buttons -->
    <?php if ($isAuthor && !$hasCompletedPurchases && $service['available']): ?>
        <div style="display: flex; gap: 10px; flex-direction: row; margin-bottom: 16px;">
            <button type="button" id="listServiceBtn" data-service-id="<?= htmlspecialchars($serviceId) ?>">Edit Service</button>
            <form method="POST" action="" style="margin: 0;">
                <button type="submit" name="delete_service" style="color: red;">Delete Service</button>
            </form>
        </div>
    <?php endif; ?>
    <?php if ($isAuthor): ?>
    <?php if ($service['available']): ?>
        <!-- Author can mark as completed for available services -->
        <form method="POST" action="" style="margin: 0;">
            <button type="submit" name="mark_completed" style="color: green;">Mark as Unavailable</button>
        </form>
    <?php else: ?>
        <!-- Check purchase status for unavailable services -->
        <?php
        $stmt = $pdo->prepare("SELECT status FROM purchases WHERE service_id = ?");
        $stmt->execute([$serviceId]);
        $purchase = $stmt->fetch(PDO::FETCH_ASSOC);
        ?>
        
        <?php if ($purchase && $purchase['status'] === 'pending'): ?>
            <!-- Author can mark as delivered for pending purchases -->
            <form method="POST" action="" style="margin: 0;">
                <button type="submit" name="mark_delivered" style="color: blue;">Mark as Delivered</button>
            </form>
        <?php else: ?>
            <!-- Display completed status and re-activate button -->
            <p style="color: gray;">This service is unavailable</p>
            <form method="POST" action="" style="margin-top:10px;">
                <button type="submit" name="make_available" style="color: blue;">Make Service Available Again</button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
<?php endif; ?>

    <?php if ($isAuthor): ?>
        <h2>Buyers / Bookings</h2>
        <?php if (empty($buyers)): ?>
            <p>No purchases/bookings yet.</p>
        <?php else: ?>
            <ul>
            <?php foreach ($buyers as $buyer): ?>
    <li>
        <strong>
            <a href="profile.php?id=<?= htmlspecialchars($buyer['client_id']) ?>">
                <?= htmlspecialchars($buyer['name']) ?> (<?= htmlspecialchars($buyer['username']) ?>)
            </a>
        </strong>
        — Status: <span><?= htmlspecialchars($buyer['status']) ?></span>
        <br>
        <small>Purchased on: <?= htmlspecialchars($buyer['purchase_date']) ?></small>
        <?php if ($buyer['status'] === 'pending'): ?>
            <form method="POST" style="display:inline;">
                <input type="hidden" name="purchase_id" value="<?= $buyer['id'] ?>">
                <button type="submit" name="mark_delivered">Mark as Delivered</button>
            </form>
        <?php elseif ($buyer['status'] === 'completed'): ?>
            <span style="color:green;">Delivered</span>
        <?php endif; ?>
    </li>
<?php endforeach; ?>
            </ul>
        <?php endif; ?>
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
            <form id="listServiceForm" method="POST" action="process_service.php" enctype="multipart/form-data" class="service-form">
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
                        <input type="number" step="0.01" min="1" name="price_per_hour" id="price_per_hour" required>
                    </div>
                    <div class="form-col">
                        <label for="min_duration">Minimum Booking (min):</label>
                        <input type="number" name="min_duration_minutes" id="min_duration" min="1" required>

                        <label for="max_duration">Maximum Booking (min):</label>
                        <input type="number" name="max_duration_minutes" id="max_duration" min="1" required>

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
                    <button type="submit">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <script src="../java/username_search.js"></script>
    <script src="../java/list_service_modal.js"></script>

    <!-- Review Form -->
    <?php 
    if (isset($_SESSION['user'])) {
        // Check if user is the buyer and service is delivered
        $stmt = $pdo->prepare("
            SELECT p.status 
            FROM purchases p 
            WHERE p.service_id = ? AND p.client_id = ?
        ");
        $stmt->execute([$serviceId, $_SESSION['user']['id']]);
        $purchase = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($purchase && $purchase['status'] === 'completed'): 
    ?>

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
    <?php } ?>

</body>
</html>
