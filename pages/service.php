<?php
session_start();
require_once __DIR__ . '/../controller/ServiceController.php';
require_once __DIR__ . '/../controller/ReviewController.php';

// Initialize controllers
$serviceController = new ServiceController();
$reviewController = new ReviewController();

$serviceId = $_GET['id'] ?? null;
if (!$serviceId) {
    echo "No service specified.";
    exit();
}

// Get logged in user info
$loggedInUserId = $_SESSION['user']['id'] ?? null;

// Fetch service info
$service = $serviceController->getServiceDetails($serviceId);
if (!$service) {
    echo "Service not found.";
    exit();
}

// Check if user is author
$isAuthor = $serviceController->isServiceAuthor($serviceId, $loggedInUserId);

// Handle service actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle delete request
    if (isset($_POST['delete_service']) && $isAuthor) {
        $serviceController->deleteService($serviceId);
        header("Location: homepage.php?success=service_deleted");
        exit();
    }
    
    // Handle mark as completed for a booking
    if (isset($_POST['mark_completed']) && $isAuthor && isset($_POST['purchase_id'])) {
        $serviceController->markBookingCompleted($_POST['purchase_id']);
        header("Location: service.php?id=" . urlencode($serviceId));
        exit();
    }
    
    // Handle unlist/relist
    if (isset($_POST['set_available']) && $isAuthor) {
        $available = $_POST['set_available'] === '1' ? 1 : 0;
        $serviceController->updateServiceAvailability($serviceId, $available);
        header("Location: service.php?id=" . urlencode($serviceId));
        exit();
    }
    
    // Handle review submission
    if (isset($_POST['submit_review']) && $loggedInUserId) {
        $rating = max(1, min(5, (int)$_POST['rating']));
        $comment = trim($_POST['comment']);
        
        if ($reviewController->saveReview($serviceId, $loggedInUserId, $rating, $comment)) {
            header("Location: service.php?id=" . urlencode($serviceId));
            exit();
        } else {
            $reviewError = "Unable to save review. You may not be eligible to review this service.";
        }
    }
}

// Fetch data for display
$buyers = $isAuthor ? $serviceController->getServiceBuyers($serviceId) : [];
$reviews = $reviewController->getServiceReviews($serviceId);
$userReview = $loggedInUserId ? $reviewController->getUserReview($serviceId, $loggedInUserId) : null;
$canReview = $loggedInUserId ? $reviewController->canUserReview($serviceId, $loggedInUserId) : false;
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
    <?php include __DIR__ . '/../templates/modals/list_service_modal.php'; ?>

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
                    <?php require_once __DIR__ . '/../templates/service/bookings.php'; ?>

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
            <?php include __DIR__ . '/../templates/service/reviews.php'; ?>
        </div>
    </div>


    <script src="../assets/js/username_search.js"></script>
    <script src="../assets/js/list_service_modal.js"></script>
</body>
</html>
