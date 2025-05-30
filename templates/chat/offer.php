
<?php foreach ($offers as $offer): ?>
    <div class="offer-box <?= $offer['sender_id'] == $senderId ? 'sent' : 'received' ?> offer-<?= htmlspecialchars($offer['status']) ?>">
        <div>
            <strong>Custom Offer:</strong> 
            <span class="status">€<?= htmlspecialchars($offer['offer_amount']) ?> (<?= htmlspecialchars($offer['status']) ?>)</span>
        </div>
        <small><?= htmlspecialchars($offer['created_at']) ?></small>
        <?php if ($offer['status'] === 'pending' && $offer['recipient_id'] == $senderId): ?>
            <div class="offer-actions">
                <form method="POST" style="width:100%; display:flex; gap:10px;">
                    <input type="hidden" name="offer_id" value="<?= $offer['id'] ?>">
                    <button class="offer-btn accept-btn" type="submit" name="offer_action" value="accepted">Accept</button>
                    <button class="offer-btn decline-btn" type="submit" name="offer_action" value="declined">Decline</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
<?php endforeach; ?>