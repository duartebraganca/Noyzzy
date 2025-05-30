<div class="chat-header">
    <h1><i class="fas fa-comments"></i> Chat with <?= htmlspecialchars($recipientUsername) ?></h1>
    <div class="header-actions">
        <?php 
        // Show appropriate back button based on context
        if ($serviceId && $isAuthor): ?>
            <a href="inbox.php?service_id=<?= htmlspecialchars($serviceId) ?>">
                <button class="header-btn"><i class="fas fa-arrow-left"></i> Back to Inbox</button>
            </a>
        <?php else: ?>
            <a href="homepage.php">
                <button class="header-btn"><i class="fas fa-arrow-left"></i> Back to Homepage</button>
            </a>
        <?php endif; ?>
    </div>
</div>