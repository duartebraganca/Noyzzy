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

$loggedInUserId = $_SESSION['user']['id'];
$isAuthor = in_array($loggedInUserId, explode(',', $service['musician_ids']));

// Handle delete request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_service']) && $isAuthor) {
    $stmt = $pdo->prepare("DELETE FROM services WHERE id = ?");
    $stmt->execute([$serviceId]);
    header("Location: homepage.php?success=service_deleted");
    exit();
}

// Handle mark as completed for a booking
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_completed']) && $isAuthor && isset($_POST['purchase_id'])) {
    $purchaseId = (int)$_POST['purchase_id'];
    $stmt = $pdo->prepare("UPDATE purchases SET status = 'completed' WHERE id = ?");
    $stmt->execute([$purchaseId]);
    header("Location: service.php?id=" . urlencode($serviceId));
    exit();
}

// Handle unlist/relist
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['set_available']) && $isAuthor) {
    $available = $_POST['set_available'] === '1' ? 1 : 0;
    $stmt = $pdo->prepare("UPDATE services SET available = ? WHERE id = ?");
    $stmt->execute([$available, $serviceId]);
    header("Location: service.php?id=" . urlencode($serviceId));
    exit();
}

// Fetch bookings for this service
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

// Handle review submission (one per user per service)
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['submit_review']) &&
    isset($_SESSION['user'])
) {
    $rating = max(1, min(5, (int)$_POST['rating']));
    $comment = trim($_POST['comment']);
    $clientId = $_SESSION['user']['id'];

    // Check if user is the buyer and booking is completed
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
        $reviewError = "You can only leave a review after your booking is marked as completed.";
    } else {
        // Insert or update review
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM reviews WHERE service_id = ? AND client_id = ?");
        $stmt->execute([$serviceId, $clientId]);
        if ($stmt->fetchColumn() == 0) {
            $stmt = $pdo->prepare("INSERT INTO reviews (service_id, client_id, rating, comment) VALUES (?, ?, ?, ?)");
            $stmt->execute([$serviceId, $clientId, $rating, $comment]);
        } else {
            $stmt = $pdo->prepare("UPDATE reviews SET rating = ?, comment = ?, created_at = CURRENT_TIMESTAMP WHERE service_id = ? AND client_id = ?");
            $stmt->execute([$rating, $comment, $serviceId, $clientId]);
        }
        header("Location: service.php?id=" . urlencode($serviceId));
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($service['title']) ?> - Service Details</title>
    <link rel="stylesheet" href="../assets/css/list_service_modal.css">
    <link rel="stylesheet" href="../assets/css/service_details.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
</head>
<body>
    <?php require_once __DIR__ . '/../templates/layout/header.php'; ?>

    <div class="service-container">
        <div class="service-header">
            <div class="header-container">
                <h1 class="service-title"><?= htmlspecialchars($service['title']) ?></h1>
                <div class="service-meta">
                    <span class="service-status <?= $service['available'] ? 'available' : 'unavailable' ?>">
                        <i class="fas <?= $service['available'] ? 'fa-check-circle' : 'fa-times-circle' ?>"></i>
                        <?= $service['available'] ? 'Available' : 'Unavailable' ?>
                    </span>
                    <span class="service-date">
                        <i class="far fa-calendar-alt"></i>
                        Created: <?= htmlspecialchars($service['created_at']) ?>
                    </span>
                </div>
            </div>
            <div class="navigation-buttons">
                <a href="profile.php" class="btn btn-secondary">
                    Back to Profile
                </a>
            </div>
        </div>

        <div class="service-content">
            <div class="details-grid">
                <!-- LEFT COLUMN: Service Details + Buttons -->
                <div class="detail-card">
                    <!-- Service Details Section -->
                    <div class="card-section">
                        <h3>Service Details</h3>
                        <p class="description"><?= htmlspecialchars($service['description']) ?></p>
                        <div class="info-grid">
                            <div class="info-item">
                                <span class="label">Genre:</span>
                                <span class="value"><?= htmlspecialchars($service['genre_name']) ?></span>
                            </div>
                            <div class="info-item">
                                <span class="label">Price per Hour:</span>
                                <span class="value">€<?= htmlspecialchars($service['price_per_hour']) ?></span>
                            </div>
                            <div class="info-item">
                                <span class="label">Duration:</span>
                                <span class="value"><?= htmlspecialchars($service['min_duration_minutes']) ?> - <?= htmlspecialchars($service['max_duration_minutes']) ?> minutes</span>
                            </div>
                        </div>
                    </div>

                    <!-- Media Section -->
                    <?php if (!empty($service['media_path'])): ?>
                    <div class="card-section">
                        <h3>Media</h3>
                        <div class="media-container">
                            <img src="../<?= htmlspecialchars($service['media_path']) ?>" alt="Service Media">
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Musicians Section -->
                    <div class="card-section">
                        <h3>Musicians</h3>
                        <div class="musicians-list">
                            <?php
                            $names = explode(', ', $service['musician_names']);
                            $ids = explode(',', $service['musician_ids']);
                            $musicians = [];
                            for ($i = 0; $i < count($names); $i++) {
                                if (isset($ids[$i]) && trim($names[$i]) !== '—') {
                                    $musicians[] = '<a href="profile.php?id=' . htmlspecialchars($ids[$i]) . '" class="musician-link">' . htmlspecialchars($names[$i]) . '</a>';
                                }
                            }
                            ?>
                            <?php if ($musicians): ?>
                                <?= implode(', ', $musicians) ?>
                            <?php else: ?>
                                <p>No musicians listed</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- MOVED: Edit & Unlist buttons -->
                    <?php if ($isAuthor): ?>
                    <div class="card-section">
                        <h3>Manage Service</h3>
                        <div class="button-group">
                            <button type="button" id="listServiceBtn" data-service-id="<?= htmlspecialchars($serviceId) ?>" class="btn btn-secondary">
                                Edit Service
                            </button>
                            
                            <form method="POST" action="" class="inline-form">
                                <?php if ($service['available']): ?>
                                    <button type="submit" name="set_available" value="0" class="btn btn-warning">
                                        Arquive Service
                                    </button>
                                <?php else: ?>
                                    <button type="submit" name="set_available" value="1" class="btn btn-success">
                                        Relist Service
                                    </button>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- RIGHT COLUMN: Bookings + Action Buttons -->
                <div class="action-panel">
                    <!-- Bookings Section -->
                    <?php if ($isAuthor): ?>
                    <div class="action-section">
                        <h3>Bookings</h3>
                        <?php if (empty($buyers)): ?>
                            <p class="empty-message">No bookings yet.</p>
                        <?php else: ?>
                            <ul class="booking-list">
                            <?php foreach ($buyers as $buyer): ?>
                                <li class="booking-item">
                                    <div class="booking-header">
                                        <a href="profile.php?id=<?= htmlspecialchars($buyer['client_id']) ?>" class="user-link">
                                            <?= htmlspecialchars($buyer['name']) ?> (<?= htmlspecialchars($buyer['username']) ?>)
                                        </a>
                                        <span class="status-badge status-<?= strtolower($buyer['status']) ?>">
                                            <?= htmlspecialchars($buyer['status']) ?>
                                        </span>
                                    </div>
                                    <div class="booking-details">
                                        <p>Purchased: <time><?= htmlspecialchars($buyer['purchase_date']) ?></time></p>
                                        <p>Event Date: <time><?= htmlspecialchars($buyer['event_date']) ?></time></p>
                                    </div>
                                    <?php if ($buyer['status'] === 'pending'): ?>
                                        <div class="booking-actions">
                                            <form method="POST">
                                                <input type="hidden" name="purchase_id" value="<?= $buyer['id'] ?>">
                                                <button type="submit" name="mark_completed" class="btn btn-success">
                                                    <i class="fas fa-check"></i> Mark as completed
                                                </button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <!-- MOVED: Chat and Delete buttons -->
                    <div class="action-section">
                        <h3>Actions</h3>
                        <div class="button-group">
                            <?php if ($isAuthor): ?>
                                <a href="inbox.php?service_id=<?= htmlspecialchars($service['id']) ?>" class="btn btn-primary">
                                    <i class="fas fa-comments"></i> View Service Chats
                                </a>
                                
                                <form method="POST" action="" class="inline-form">
                                    <button type="submit" name="delete_service" class="btn btn-danger">
                                        <i class="fas fa-trash"></i> Delete Service
                                    </button>
                                </form>
                            <?php endif; ?>
                            
                            <?php if (isset($_SESSION['user']) && !$isAuthor): ?>
                                <?php
                                $musicianIds = explode(',', $service['musician_ids']);
                                $mainMusicianId = $musicianIds[0];
                                ?>
                                <a href="chat.php?user_id=<?= htmlspecialchars($mainMusicianId) ?>&service_id=<?= htmlspecialchars($service['id']) ?>" class="btn btn-primary">
                                    <i class="fas fa-comment"></i> Chat with Musician
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Reviews Section -->
            <div class="reviews-section">
                <h2 class="section-title">Reviews</h2>
                <?php if ($reviews): ?>
                    <ul class="reviews-list">
                        <?php foreach ($reviews as $review): ?>
                            <li class="review-item">
                                <div class="review-header">
                                    <a href="profile.php?id=<?= htmlspecialchars($review['client_id']) ?>" class="user-link">
                                        <?= htmlspecialchars($review['name'] ?? 'Unknown') ?> (<?= htmlspecialchars($review['username'] ?? '') ?>)
                                    </a>
                                    <div class="rating">
                                        <?php for($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star <?= $i <= $review['rating'] ? 'filled' : '' ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                <p class="review-content"><?= htmlspecialchars($review['comment']) ?></p>
                                <p class="review-date"><time><?= htmlspecialchars($review['created_at']) ?></time></p>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="empty-message">No reviews yet.</p>
                <?php endif; ?>
                
                <!-- Review Form -->
                <?php 
                if (isset($_SESSION['user'])) {
                    // Check if user is the buyer and booking is completed
                    $stmt = $pdo->prepare("
                        SELECT p.status 
                        FROM purchases p 
                        WHERE p.service_id = ? AND p.client_id = ?
                    ");
                    $stmt->execute([$serviceId, $_SESSION['user']['id']]);
                    $purchase = $stmt->fetch(PDO::FETCH_ASSOC);

                    if ($purchase && $purchase['status'] === 'completed'): 
                ?>
                <div class="review-form-container">
                    <h3><?= $userReview ? 'Edit Your Review' : 'Write a Review' ?></h3>
                    <?php if (!empty($reviewError)): ?>
                        <p class="error-message"><?= htmlspecialchars($reviewError) ?></p>
                    <?php endif; ?>
                    <form method="POST" action="" class="review-form">
                        <div class="form-group">
                            <label for="rating">Rating:</label>
                            <div class="rating-input">
                                <?php for($i = 1; $i <= 5; $i++): ?>
                                    <input type="radio" name="rating" id="rating-<?= $i ?>" value="<?= $i ?>" 
                                        <?= (isset($userReview['rating']) && $userReview['rating'] == $i) ? 'checked' : '' ?> required>
                                    <label for="rating-<?= $i ?>"><i class="fas fa-star"></i></label>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="comment">Comment:</label>
                            <textarea name="comment" id="comment" rows="3" required><?= htmlspecialchars($userReview['comment'] ?? '') ?></textarea>
                        </div>
                        <button type="submit" name="submit_review" class="btn btn-primary">
                            <?= $userReview ? 'Update Review' : 'Submit Review' ?>
                        </button>
                    </form>
                </div>
                <?php endif; } ?>
            </div>
        </div>
    </div>

    <!-- List Service Modal (for editing) -->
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

    <script src="../assets/js/username_search.js"></script>
    <script src="../assets/js/list_service_modal.js"></script>
</body>
</html>
