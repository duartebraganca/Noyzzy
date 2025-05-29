<link rel="stylesheet" href="../assets/css/layout/service_card.css">

<?php
// Process musician data for display
$names = explode(', ', $service['musician_names']);
$ids = explode(',', $service['musician_ids']);
$musicians = [];

// Format musician links
for ($i = 0; $i < count($names); $i++) {
    if (isset($ids[$i]) && trim($names[$i]) !== '—') {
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

<div class="service-card">
    <h3>
        <a href="service.php?id=<?= htmlspecialchars($service['id']) ?>">
            <?= htmlspecialchars($service['title']) ?>
        </a>
    </h3>
    <p><strong>Musicians:</strong> <?= $musicians ? implode(', ', $musicians) : '—' ?></p>
    <p><?= htmlspecialchars($service['description']) ?></p>
    <p>Genre: <?= htmlspecialchars($service['genre']) ?></p>
    <p>Price per Hour: €<?= htmlspecialchars($service['price_per_hour']) ?></p>
    <p>
        Average Rating: 
        <?php if ($service['avg_rating'] === null): ?>
            No Reviews
        <?php else: ?>
            <?= htmlspecialchars(number_format($service['avg_rating'], 1)) ?>/5
        <?php endif; ?>
    </p>
    <p>Min Duration: <?= htmlspecialchars($service['min_duration_minutes']) ?> min</p>
    <p>Max Duration: <?= htmlspecialchars($service['max_duration_minutes']) ?> min</p>
    <?php if (!empty($service['media_path'])): ?>
        <img src="../<?= htmlspecialchars($service['media_path']) ?>" alt="Service Media" style="max-width: 200px; max-height: 200px;">
    <?php endif; ?>
    
    <?php if ($isAuthor): ?>
        <a href="service_chat_inbox.php?service_id=<?= htmlspecialchars($service['id']) ?>">
            <button type="button">View Service Chats</button>
        </a>
    <?php else: ?>
        <button type="button" class="simulate-payment-btn" 
                data-service-id="<?= htmlspecialchars($service['id']) ?>"
                data-price-per-hour="<?= htmlspecialchars($service['price_per_hour']) ?>"
                data-min-duration="<?= htmlspecialchars($service['min_duration_minutes']) ?>"
                data-max-duration="<?= htmlspecialchars($service['max_duration_minutes']) ?>">
            Simulate Payment
        </button>
    <?php endif; ?>
    <span class="payment-status" id="payment-status-<?= htmlspecialchars($service['id']) ?>"></span>
</div>