<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}
$pdo = new PDO('sqlite:../database/database.db');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$recipientId = $_GET['user_id'] ?? null;
$serviceId = $_GET['service_id'] ?? null; 
$senderId = $_SESSION['user']['id'];

if (!$recipientId) {
    echo "Invalid chat.";
    exit();
}

// Fetch recipient's username
$stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
$stmt->execute([$recipientId]);
$recipient = $stmt->fetch();
$recipientUsername = $recipient ? $recipient['username'] : 'User #' . $recipientId;

$allowed = false;
if ($serviceId) {
    $stmt = $pdo->prepare("SELECT GROUP_CONCAT(musician_id) AS musician_ids FROM service_musicians WHERE service_id = ?");
    $stmt->execute([$serviceId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $musicianIds = $row && $row['musician_ids'] ? explode(',', $row['musician_ids']) : [];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM custom_offers WHERE service_id = ? AND ((sender_id = ? AND recipient_id = ?) OR (sender_id = ? AND recipient_id = ?))");
    $stmt->execute([$serviceId, $senderId, $recipientId, $recipientId, $senderId]);
    $hasOffers = $stmt->fetchColumn() > 0;
    
    if ($senderId == $_SESSION['user']['id'] || $recipientId == $_SESSION['user']['id'] || in_array($_SESSION['user']['id'], $musicianIds) || $hasOffers) {
        $allowed = true;
    }
} else {
    if ($senderId == $_SESSION['user']['id'] || $recipientId == $_SESSION['user']['id']) {
        $allowed = true;
    }
}

if (!$allowed) {
    echo "Invalid chat.";
    exit();
}

// Handle sending a message
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['message']) && !empty($_POST['message'])) {
        $content = trim($_POST['message']);
        if ($content !== '') {
            $stmt = $pdo->prepare("INSERT INTO messages (sender_id, recipient_id, service_id, content) VALUES (?, ?, ?, ?)");
            $stmt->execute([$senderId, $recipientId, $serviceId, $content]);
        }
        header("Location: chat.php?user_id=$recipientId" . ($serviceId ? "&service_id=$serviceId" : ""));
        exit();
    }
    // Handle custom offer
    if (isset($_POST['custom_offer_amount'])) {
        $offerAmount = floatval($_POST['custom_offer_amount']);
        if ($offerAmount > 0) {
            $stmt = $pdo->prepare("INSERT INTO custom_offers (service_id, sender_id, recipient_id, offer_amount) VALUES (?, ?, ?, ?)");
            $stmt->execute([$serviceId, $senderId, $recipientId, $offerAmount]);
        }
        header("Location: chat.php?user_id=$recipientId" . ($serviceId ? "&service_id=$serviceId" : ""));
        exit();
    }
    // Handle accept/decline offer
    if (isset($_POST['offer_action']) && isset($_POST['offer_id'])) {
        $offerId = intval($_POST['offer_id']);
        $action = $_POST['offer_action'];
        if (in_array($action, ['accepted', 'declined'])) {
            $stmt = $pdo->prepare("UPDATE custom_offers SET status = ? WHERE id = ?");
            $stmt->execute([$action, $offerId]);
        }
        header("Location: chat.php?user_id=$recipientId" . ($serviceId ? "&service_id=$serviceId" : ""));
        exit();
    }
}

// Fetch messages
$query = "
    SELECT m.*, u.username AS sender_username
    FROM messages m
    JOIN users u ON m.sender_id = u.id
    WHERE ((m.sender_id = :user1 AND m.recipient_id = :user2) OR (m.sender_id = :user2 AND m.recipient_id = :user1))
";
$params = ['user1' => $senderId, 'user2' => $recipientId];

if ($serviceId) {
    $query .= " AND m.service_id = :service_id";
    $params['service_id'] = $serviceId;
} else {
    $query .= " AND m.service_id IS NULL";
}

$query .= " ORDER BY m.sent_at ASC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch custom offers
$offers = [];
if ($serviceId) {
    $stmt = $pdo->prepare("SELECT * FROM custom_offers WHERE service_id = ? AND ((sender_id = ? AND recipient_id = ?) OR (sender_id = ? AND recipient_id = ?)) ORDER BY created_at ASC");
    $stmt->execute([$serviceId, $senderId, $recipientId, $recipientId, $senderId]);
    $offers = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat with <?= htmlspecialchars($recipientUsername) ?></title>
    <link rel="stylesheet" href="../assets/css/chat.css">
</head>
<body>
    <div class="chat-container">
        <div class="chat-header">
            <h1><i class="fas fa-comments"></i> Chat with <?= htmlspecialchars($recipientUsername) ?></h1>
            <div class="header-actions">
                <?php if ($serviceId): ?>
                    <a href="service_chat_inbox.php?service_id=<?= htmlspecialchars($serviceId) ?>">
                        <button class="header-btn"><i class="fas fa-arrow-left"></i> Back to Inbox</button>
                    </a>
                <?php else: ?>
                    <a href="homepage.php">
                        <button class="header-btn"><i class="fas fa-arrow-left"></i> Back</button>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="chat-messages" id="messagesContainer">
            <?php foreach ($messages as $msg): ?>
                <div class="message <?= $msg['sender_id'] == $senderId ? 'sent' : 'received' ?>">
                    <strong><?= htmlspecialchars($msg['sender_username']) ?>:</strong>
                    <?= nl2br(htmlspecialchars($msg['content'])) ?>
                    <small><?= htmlspecialchars($msg['sent_at']) ?></small>
                </div>
            <?php endforeach; ?>
            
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
        </div>

        <div class="chat-input-area">
            <form method="POST" class="message-form">
                <textarea name="message" placeholder="Type your message..." required></textarea>
                <button type="submit">Send <i class="fas fa-paper-plane"></i></button>
            </form>

            <?php if ($serviceId): ?>
                <button class="offer-toggle-btn" onclick="toggleOfferForm()">
                    <i class="fas fa-file-invoice-dollar"></i> Send Custom Offer
                </button>
                
                <form method="POST" id="custom-offer-form" style="display: none;">
                    <label>Custom Offer Details</label>
                    <div class="offer-input-group">
                        <span>Amount (€):</span>
                        <input type="number" name="custom_offer_amount" min="1" step="0.01" placeholder="Enter amount" required>
                    </div>
                    <div class="offer-form-buttons">
                        <button type="submit">Send Offer</button>
                        <button type="button" onclick="toggleOfferForm()">Cancel</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function toggleOfferForm() {
            const form = document.getElementById('custom-offer-form');
            form.style.display = form.style.display === 'none' ? 'flex' : 'none';
        }
        
        // Auto-scroll to bottom of messages
        const messagesContainer = document.getElementById('messagesContainer');
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
    </script>
</body>
</html>