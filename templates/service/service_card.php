<?php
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
    <p>Price per Hour: €<?= htmlspecialchars($displayPrice) ?></p>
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
                data-price-per-hour="<?= htmlspecialchars($displayPrice) ?>"
                data-min-duration="<?= htmlspecialchars($service['min_duration_minutes']) ?>"
                data-max-duration="<?= htmlspecialchars($service['max_duration_minutes']) ?>">
            Simulate Payment
        </button>
    <?php endif; ?>
    <span class="payment-status" id="payment-status-<?= htmlspecialchars($service['id']) ?>"></span>
</div>