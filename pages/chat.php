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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: #fcf6f6;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .chat-container {
            width: 100%;
            max-width: 800px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            height: 90vh;
        }
        
        /* Header styles */
        .chat-header {
            background: linear-gradient(90deg, #c34542 0%, #dfe09d 100%);
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .chat-header h1 {
            font-size: 1.4rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .header-actions {
            display: flex;
            gap: 10px;
        }
        
        .header-btn {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .header-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
        }
        
        /* Messages area */
        .chat-messages {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            background: #f9fafc;
            gap: 15px;
        }
        
        /* Message bubbles */
        .message {
            max-width: 75%;
            margin-bottom: 5px;
            padding: 12px 15px;
            border-radius: 18px;
            position: relative;
            animation: fadeIn 0.3s ease;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }
        
        .sent {
            align-self: flex-end;
            background: #e3f2fd;
            border-bottom-right-radius: 5px;
        }
        
        .received {
            align-self: flex-start;
            background: #ffffff;
            border: 1px solid #eaeaea;
            border-bottom-left-radius: 5px;
        }
        
        .message strong {
            color: #5b7cfa;
            font-weight: 600;
        }
        
        .message small {
            display: block;
            margin-top: 5px;
            font-size: 0.75rem;
            color: #888;
            text-align: right;
        }
        
        /* Offer boxes */
        .offer-box {
            padding: 15px;
            margin: 5px 0;
            border-radius: 12px;
            position: relative;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
            max-width: 75%;
            animation: slideIn 0.4s ease;
        }
        
        .offer-box.sent {
            align-self: flex-end;
            background: linear-gradient(to right, #e3f2fd, #f0f7ff);
            border: 1px solid #d1e3f8;
        }
        
        .offer-box.received {
            align-self: flex-start;
            background: linear-gradient(to right, #ffffff, #fafafa);
            border: 1px solid #eeeeee;
        }
        
        .offer-pending {
            border-left: 4px solid #ffc107;
        }
        
        .offer-accepted {
            border-left: 4px solid #28a745;
        }
        
        .offer-declined {
            border-left: 4px solid #dc3545;
        }
        
        .offer-box strong {
            color: #444;
            font-weight: 600;
        }
        
        .offer-box .status {
            font-weight: 500;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 0.85rem;
            margin-left: 8px;
        }
        
        .offer-pending .status {
            background: rgba(255, 193, 7, 0.15);
            color: #b8860b;
        }
        
        .offer-accepted .status {
            background: rgba(40, 167, 69, 0.15);
            color: #228B22;
        }
        
        .offer-declined .status {
            background: rgba(220, 53, 69, 0.15);
            color: #B22222;
        }
        
        .offer-actions {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }
        
        .offer-btn {
            flex: 1;
            padding: 8px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .accept-btn {
            background: #28a745;
            color: white;
        }
        
        .decline-btn {
            background: #dc3545;
            color: white;
        }
        
        /* Input area */
        .chat-input-area {
            padding: 20px;
            background: #f5f7fb;
            border-top: 1px solid #eaeef5;
        }
        
        .message-form {
            display: flex;
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .message-form textarea {
            flex: 1;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 25px;
            resize: none;
            height: 50px;
            font-size: 1rem;
            transition: all 0.3s;
        }
        
        .message-form textarea:focus {
            outline: none;
            border-color: #6a11cb;
            box-shadow: 0 0 0 3px rgba(106, 17, 203, 0.1);
        }
        
        .message-form button {
            background: #c34542;
            color: white;
            border: none;
            border-radius: 25px;
            padding: 0 25px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .message-form button:hover {
            background: #c34542;
            transform: translateY(-2px);
        }
        
        /* Custom offer button */
        .offer-toggle-btn {
            background: transparent;
            border: 2px solid #c34542;
            color: #c34542;
            padding: 8px 15px;
            border-radius: 25px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
            display: block;
            margin: 0 auto;
        }
        
        .offer-toggle-btn:hover {
            background: #c34542;
            color: white;
        }
        
        /* Custom offer form */
        #custom-offer-form {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin-top: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        #custom-offer-form label {
            font-weight: 500;
            color: #555;
        }
        
        .offer-input-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .offer-input-group span {
            font-weight: 500;
        }
        
        #custom-offer-form input {
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            flex: 1;
        }
        
        .offer-form-buttons {
            display: flex;
            gap: 10px;
        }
        
        .offer-form-buttons button {
            flex: 1;
            padding: 10px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .offer-form-buttons button[type="submit"] {
            background: #6a11cb;
            color: white;
            border: none;
        }
        
        .offer-form-buttons button[type="submit"]:hover {
            background: #2575fc;
        }
        
        .offer-form-buttons button[type="button"] {
            background: #f8f9fa;
            border: 1px solid #ddd;
            color: #555;
        }
        
        .offer-form-buttons button[type="button"]:hover {
            background: #e9ecef;
        }
        
        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @keyframes slideIn {
            from { opacity: 0; transform: translateX(20px); }
            to { opacity: 1; transform: translateX(0); }
        }
        
        /* Scrollbar styling */
        .chat-messages::-webkit-scrollbar {
            width: 8px;
        }
        
        .chat-messages::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }
        
        .chat-messages::-webkit-scrollbar-thumb {
            background: #c1c1c1;
            border-radius: 10px;
        }
        
        .chat-messages::-webkit-scrollbar-thumb:hover {
            background: #a8a8a8;
        }
        
        /* Responsive adjustments */
        @media (max-width: 600px) {
            .chat-container {
                height: 95vh;
                border-radius: 10px;
            }
            
            .chat-header h1 {
                font-size: 1.2rem;
            }
            
            .message, .offer-box {
                max-width: 85%;
            }
            
            .message-form {
                flex-direction: column;
            }
            
            .message-form button {
                padding: 12px;
            }
            
            .header-actions {
                flex-direction: column;
                gap: 5px;
            }
        }
    </style>
</head>
<body>
    <div class="chat-container">
        <div class="chat-header">
            <h1><i class="fas fa-comments"></i> Chat with <?= htmlspecialchars($recipientUsername) ?></h1>
            <div class="header-actions">
                <a href="homepage.php"><button class="header-btn"><i class="fas fa-arrow-left"></i> Back</button></a>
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