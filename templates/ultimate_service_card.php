<link rel="stylesheet" href="../assets/css/layout/service_card.css">

<?php
// Process musician data for display
$names = explode(', ', $service['musician_names'] ?? '');
$ids = explode(',', $service['musician_ids'] ?? '');
$musicians = [];

// Format musician links
for ($i = 0; $i < count($names); $i++) {
    if (isset($ids[$i]) && trim($names[$i] ?? '') !== '—') {
        if (isset($_SESSION['user']) && $_SESSION['user']['id'] != $ids[$i]) {
            $musicians[] = '<a href="profile.php?id=' . htmlspecialchars($ids[$i]) . '">' . 
                htmlspecialchars($names[$i]) . '</a>' .
                ' <a href="chat.php?user_id=' . htmlspecialchars($ids[$i]) . 
                '&service_id=' . htmlspecialchars($service['id']) . 
                '"><button type="button">Chat</button></a>';
        } else {
            $musicians[] = '<a href="profile.php?id=' . htmlspecialchars($ids[$i]) . '">' . 
                htmlspecialchars($names[$i]) . '</a>';
        }
    }
}

// Check if current user is a musician in this service
$isAuthor = false;
if (isset($_SESSION['user'])) {
    $isAuthor = in_array($_SESSION['user']['id'], $ids);
}

// Check if we're showing purchase details (profile page case)
$showPurchaseDetails = isset($activeTab) && $activeTab === 'purchased';
// Detect if we're on a profile page
$isProfilePage = basename($_SERVER['PHP_SELF']) === 'profile.php';
?>

<div class="service-card">
    <!-- Card Header -->
    <div class="service-card-header">
        <h3>
            <a href="service.php?id=<?= htmlspecialchars($service['id']) ?>">
                <?= htmlspecialchars($service['title']) ?>
            </a>
        </h3>
        
        <!-- Service Media (if available) -->
        <?php if (!empty($service['media_path'])): ?>
            <div class="service-media">
                <img src="../<?= htmlspecialchars($service['media_path']) ?>" alt="Service Media">
            </div>
        <?php endif; ?>
    </div>
    
    <!-- These hidden paragraphs will match the structure expected by payment_modal.js -->
    <p style="display:none;"><strong>Musicians:</strong> <?= $musicians ? implode(', ', $musicians) : '—' ?></p>
    <p style="display:none;"><?= htmlspecialchars($service['description']) ?></p>
    <p style="display:none;">Genre: <?= htmlspecialchars($service['genre'] ?? $service['genre_name'] ?? '—') ?></p>
    <p style="display:none;">Price per Hour: €<?= htmlspecialchars($service['price_per_hour']) ?></p>
    <p style="display:none;">
        Average Rating: 
        <?php if (empty($service['avg_rating'])): ?>
            No Reviews
        <?php else: ?>
            <?= htmlspecialchars(number_format($service['avg_rating'], 1)) ?>/5
        <?php endif; ?>
    </p>
    <p style="display:none;">Min Duration: <?= htmlspecialchars($service['min_duration_minutes']) ?> min</p>
    <p style="display:none;">Max Duration: <?= htmlspecialchars($service['max_duration_minutes']) ?> min</p>
    
    <!-- Card Content -->
    <div class="service-card-content">
        <!-- Left Column -->
        <div class="service-details">
            <p class="service-description"><?= htmlspecialchars($service['description']) ?></p>
            
            <div class="service-meta">
                <div class="meta-item">
                    <span class="meta-label">Genre:</span>
                    <span class="genre-tag"><?= htmlspecialchars($service['genre'] ?? $service['genre_name'] ?? '—') ?></span>
                </div>
                
                <div class="meta-item">
                    <span class="meta-label">Price:</span>
                    <span class="price">€<?= htmlspecialchars($service['price_per_hour']) ?>/hour</span>
                </div>
                
                <div class="meta-item">
                    <span class="meta-label">Duration:</span>
                    <span><?= htmlspecialchars($service['min_duration_minutes']) ?>-<?= htmlspecialchars($service['max_duration_minutes'] ?? $service['min_duration_minutes']) ?> min</span>
                </div>
                
                <div class="meta-item">
                    <span class="meta-label">Rating:</span>
                    <?php if (empty($service['avg_rating'])): ?>
                        <span>No Reviews</span>
                    <?php else: ?>
                        <span class="rating">
                            <?= htmlspecialchars(number_format($service['avg_rating'], 1)) ?>/5
                        </span>
                    <?php endif; ?>
                </div>
                
                <div class="meta-item musicians">
                    <span class="meta-label">Musicians:</span>
                    <div class="musician-list">
                        <?= $musicians ? implode('<br>', $musicians) : '—' ?>
                    </div>
                </div>
            </div>
            
            <!-- Purchase Details (shown only on profile page in purchased tab) -->
            <?php if ($showPurchaseDetails): ?>
                <div class="purchase-details">
                    <div class="purchase-meta-item">
                        <span class="meta-label">Purchased:</span>
                        <span><?= date('M j, Y', strtotime($service['purchase_date'])) ?></span>
                    </div>
                    
                    <div class="purchase-meta-item">
                        <span class="meta-label">Status:</span>
                        <span class="status-<?= $service['purchase_status'] ?>">
                            <?= ucfirst($service['purchase_status']) ?>
                        </span>
                    </div>
                    
                    <div class="purchase-meta-item">
                        <span class="meta-label">Event Date:</span>
                        <span><?= date('M j, Y', strtotime($service['event_date'])) ?></span>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Card Footer with Actions -->
    <div class="service-card-footer">
        <?php if ($isAuthor): ?>
            <a href="service_chat_inbox.php?service_id=<?= htmlspecialchars($service['id']) ?>" class="action-button primary-button">
                View Service Chats
            </a>
        <?php elseif (!$isProfilePage): // Only show simulate payment if NOT on profile page ?>
            <button type="button" class="simulate-payment-btn" 
                    data-service-id="<?= htmlspecialchars($service['id']) ?>"
                    data-price-per-hour="<?= htmlspecialchars($service['price_per_hour']) ?>"
                    data-min-duration="<?= htmlspecialchars($service['min_duration_minutes']) ?>"
                    data-max-duration="<?= htmlspecialchars($service['max_duration_minutes'] ?? $service['min_duration_minutes']) ?>">
                Simulate Payment
            </button>
        <?php else: // Show reviews on profile page ?>
            <div class="service-reviews">
                <h4>Recent Reviews</h4>
                <?php if (isset($service['reviews']) && count($service['reviews']) > 0): ?>
                    <div class="reviews-list">
                        <?php foreach ($service['reviews'] as $review): ?>
                            <div class="review-item">
                                <div class="review-header">
                                    <span class="review-author"><?= htmlspecialchars($review['client_name']) ?></span>
                                    <span class="review-rating">
                                        <?= str_repeat('★', (int)$review['rating']) . str_repeat('☆', 5 - (int)$review['rating']) ?>
                                    </span>
                                </div>
                                <p class="review-comment"><?= htmlspecialchars($review['comment']) ?></p>
                                <span class="review-date"><?= date('M j, Y', strtotime($review['created_at'])) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="no-reviews">No reviews yet</p>
                <?php endif; ?>
                <a href="service.php?id=<?= htmlspecialchars($service['id']) ?>" class="view-service-link">View Service Details</a>
            </div>
        <?php endif; ?>
    </div>
    <span class="payment-status" id="payment-status-<?= htmlspecialchars($service['id']) ?>"></span>
</div>