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