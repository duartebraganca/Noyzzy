
<?php foreach ($messages as $msg): ?>
    <div class="message <?= $msg['sender_id'] == $senderId ? 'sent' : 'received' ?>">
        <strong><?= htmlspecialchars($msg['sender_username']) ?>:</strong>
        <?= nl2br(htmlspecialchars($msg['content'])) ?>
        <small><?= htmlspecialchars($msg['sent_at']) ?></small>
    </div>
<?php endforeach; ?>