
<div class="chat-header">
    <h1><i class="fas fa-comments"></i> Chat with <?= htmlspecialchars($recipientUsername) ?></h1>
    <div class="header-actions">
        <?php if ($serviceId): ?>
            <a href="inbox.php?service_id=<?= htmlspecialchars($serviceId) ?>">
                <button class="header-btn"><i class="fas fa-arrow-left"></i> Back to Inbox</button>
            </a>
        <?php else: ?>
            <a href="homepage.php">
                <button class="header-btn"><i class="fas fa-arrow-left"></i> Back</button>
            </a>
        <?php endif; ?>
    </div>
</div>