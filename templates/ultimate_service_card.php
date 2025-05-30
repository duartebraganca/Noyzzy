<link rel="stylesheet" href="../assets/css/layout/service_card.css">

<?php
// Define context variables
$isProfilePage = basename($_SERVER['PHP_SELF']) === 'profile.php';
$showPurchaseDetails = isset($activeTab) && $activeTab === 'purchased';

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
?>

<!-- Add a special class to the card when on profile page -->
<div class="service-card single-column <?= $isProfilePage ? 'profile-card' : '' ?>">
    <!-- Card Header -->
    <div class="service-card-header">
        <h3 class="<?= $isProfilePage ? 'text-center' : '' ?>">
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
    
    <!-- Hidden paragraphs for payment_modal.js -->
   <!-- These hidden paragraphs will match the structure expected by payment_modal.js -->
    <p style="display:none;"><strong>Musicians:</strong> <?= $musicians ? implode(', ', $musicians) : '—' ?></p>
    <p style="display:none;"><?= htmlspecialchars($service['description']) ?></p>
    <p style="display:none;">Genre: <?= htmlspecialchars($service['genre'] ?? $service['genre_name'] ?? '—') ?></p>
    <p style="display:none;">Price per Hour: €<?= htmlspecialchars($service['price_per_hour']) ?></p>
    <p style="display:none;">
    
    <!-- Card Content - Single Column Layout -->
    <div class="service-card-content <?= $isProfilePage ? 'profile-content' : '' ?>">
        <p class="service-description <?= $isProfilePage ? 'text-center' : '' ?>"><?= htmlspecialchars($service['description']) ?></p>
        
        <div class="info-row">
            <span class="meta-label">Genre:</span>
            <span class="genre-tag"><?= htmlspecialchars($service['genre'] ?? $service['genre_name'] ?? '—') ?></span>
        </div>
        
        <div class="info-row">
            <span class="meta-label">Price:</span>
            <span class="price">€<?= htmlspecialchars($service['price_per_hour']) ?>/hour</span>
        </div>
        
        <div class="info-row">
            <span class="meta-label">Duration:</span>
            <span><?= htmlspecialchars($service['min_duration_minutes']) ?>-<?= htmlspecialchars($service['max_duration_minutes'] ?? $service['min_duration_minutes']) ?> min</span>
        </div>
        
        <div class="info-row">
            <span class="meta-label">Musicians:</span>
            <div class="musician-list">
                <?= $musicians ? implode('<br>', $musicians) : '—' ?>
            </div>
        </div>
        
        <!-- Purchase Details (shown only on profile page in purchased tab) -->
        <?php if ($showPurchaseDetails): ?>
            <div class="purchase-details">
                <div class="info-row">
                    <span class="meta-label">Purchased:</span>
                    <span><?= date('M j, Y', strtotime($service['purchase_date'])) ?></span>
                </div>
                
                <div class="info-row">
                    <span class="meta-label">Status:</span>
                    <span class="status-<?= $service['purchase_status'] ?>">
                        <?= ucfirst($service['purchase_status']) ?>
                    </span>
                </div>
                
                <div class="info-row">
                    <span class="meta-label">Event Date:</span>
                    <span><?= date('M j, Y', strtotime($service['event_date'])) ?></span>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Card Footer with Actions - Single Column -->
    <div class="service-card-footer <?= $isProfilePage ? 'centered-footer' : '' ?>">
        <div class="button-container <?= $isProfilePage ? 'centered-container' : '' ?>">
            <?php if ($isProfilePage): ?>
                <a href="inbox.php?service_id=<?= htmlspecialchars($service['id']) ?>" class="action-button primary-button centered-button">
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
            <?php endif; ?>
        </div>
        <span class="payment-status" id="payment-status-<?= htmlspecialchars($service['id']) ?>"></span>
    </div>
</div>