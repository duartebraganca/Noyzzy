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

$allowed = false;
if ($serviceId) {
    $stmt = $pdo->prepare("SELECT GROUP_CONCAT(musician_id) AS musician_ids FROM service_musicians WHERE service_id = ?");
    $stmt->execute([$serviceId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    // Might remove musicianIds
    $musicianIds = $row && $row['musician_ids'] ? explode(',', $row['musician_ids']) : [];
    
    // Check if there are any custom offers between users
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM custom_offers WHERE service_id = ? AND ((sender_id = ? AND recipient_id = ?) OR (sender_id = ? AND recipient_id = ?))");
    $stmt->execute([$serviceId, $senderId, $recipientId, $recipientId, $senderId]);
    $hasOffers = $stmt->fetchColumn() > 0;
    
    if ($senderId == $_SESSION['user']['id'] || $recipientId == $_SESSION['user']['id'] || in_array($_SESSION['user']['id'], $musicianIds) || $hasOffers) {
        $allowed = true;
    }
} else {
    // profile chats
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

        // Possibly implement ajax to update the chat without reloading the page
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

// Fetch messages between these two users (using $query and $params instead of directly $pdo->... because of the if else)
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

// Fetch custom offers between these users for this service (offers intialized before because if not the loop $offers as $offer breaks)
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
    <title>Chat</title>
    <style>
        .offer-box { border: 1px solid #888; padding: 8px; margin: 8px 0; background: #f9f9f9; }
        .offer-pending { color: #b8860b; }
        .offer-accepted { color: #228B22; }
        .offer-declined { color: #B22222; }
    </style>
</head>
<body>
    <h1>Chat with User #<?= htmlspecialchars($recipientId) ?></h1>
    <div style="border:1px solid #ccc; padding:10px; max-width:400px; height:300px; overflow-y:auto;">
        <?php foreach ($messages as $msg): ?>
            <div>
                <strong><?= htmlspecialchars($msg['sender_username']) ?>:</strong>
                <?= nl2br(htmlspecialchars($msg['content'])) ?>
                <small style="color:gray;"> <?= htmlspecialchars($msg['sent_at']) ?></small>
            </div>
        <?php endforeach; ?>
        <?php foreach ($offers as $offer): ?>
            <div class="offer-box offer-<?= htmlspecialchars($offer['status']) ?>">
                <strong>Custom Offer:</strong> €<?= htmlspecialchars($offer['offer_amount']) ?>
                <span>(<?= htmlspecialchars($offer['status']) ?>)</span>
                <small style="color:gray;"> <?= htmlspecialchars($offer['created_at']) ?></small><br>
                <?php if ($offer['status'] === 'pending' && $offer['recipient_id'] == $senderId): ?>
                    <form method="POST">
                        <input type="hidden" name="offer_id" value="<?= $offer['id'] ?>">
                        <button type="submit" name="offer_action" value="accepted">Accept</button>
                        <button type="submit" name="offer_action" value="declined">Decline</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <form method="POST" style="margin-top:10px;">
        <textarea name="message" rows="2" cols="40" required></textarea><br>
        <button type="submit">Send</button>
    </form>
    <?php if ($serviceId): ?>
    <!-- some java to show/hide the custom offer button -->
    <button onclick="document.getElementById('custom-offer-form').style.display='block'">Send Custom Offer</button>
    <form method="POST" id="custom-offer-form" style="display:none; margin-top:10px;">
        <label>Custom Offer Amount (€): <input type="number" name="custom_offer_amount" min="1" step="1" required></label>
        <button type="submit">Send Offer</button>
        <button type="button" onclick="this.form.style.display='none'">Cancel</button>
    </form>
    <?php endif; ?>
    <a href="homepage.php"><button>Back</button></a>
</body>
</html>