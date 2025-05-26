<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/Chat.php';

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

$chat = new Chat($pdo, $senderId, $recipientId, $serviceId);

if (!$chat->isChatAllowed()) {
    echo "Invalid chat.";
    exit();
}

// Handle sending a message
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['message']) && !empty($_POST['message'])) {
        $content = trim($_POST['message']);
        if ($content !== '') {
            $chat->sendMessage($content);
        }
        header("Location: chat.php?user_id=$recipientId" . ($serviceId ? "&service_id=$serviceId" : ""));
        exit();
    }
    // Handle custom offer
    if (isset($_POST['custom_offer_amount'])) {
        $offerAmount = floatval($_POST['custom_offer_amount']);
        if ($offerAmount > 0) {
            $chat->sendOffer($offerAmount);
        }
        header("Location: chat.php?user_id=$recipientId" . ($serviceId ? "&service_id=$serviceId" : ""));
        exit();
    }
    // Handle accept/decline offer
    if (isset($_POST['offer_action']) && isset($_POST['offer_id'])) {
        $offerId = intval($_POST['offer_id']);
        $action = $_POST['offer_action'];
        if (in_array($action, ['accepted', 'declined'])) {
            $chat->handleOffer($offerId, $action);
        }
        header("Location: chat.php?user_id=$recipientId" . ($serviceId ? "&service_id=$serviceId" : ""));
        exit();
    }
}

$otherUser = $chat->getOtherUserInfo();
$messages = $chat->getMessages();
$offers = $chat->getOffers();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Chat with <?= htmlspecialchars($otherUser['username']) ?></title>
    <style>
        .offer-box { border: 1px solid #888; padding: 8px; margin: 8px 0; background: #f9f9f9; }
        .offer-pending { color: #b8860b; }
        .offer-accepted { color: #228B22; }
        .offer-declined { color: #B22222; }
    </style>
</head>
<body>
    <h1>Chat with <?= htmlspecialchars($otherUser['username']) ?></h1>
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