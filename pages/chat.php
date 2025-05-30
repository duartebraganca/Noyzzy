<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

require_once __DIR__ . '/../controller/ChatController.php';

$controller = new ChatController();

$recipientId = $_GET['user_id'] ?? null;
$serviceId = $_GET['service_id'] ?? null; 
$senderId = $_SESSION['user']['id'];

// Get recipient info
$recipient = $controller->getRecipientInfo($recipientId);
if (!$recipient) {
    echo "Invalid chat.";
    exit();
}
$recipientUsername = $recipient['username'];

// Check access permissions
if (!$controller->checkAccess($senderId, $recipientId, $serviceId)) {
    echo "You don't have permission to view this chat.";
    exit();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['message'])) {
        $controller->handleMessageSubmission($senderId, $recipientId, $serviceId, $_POST['message']);
    }
    else if (isset($_POST['custom_offer_amount'])) {
        $controller->handleOfferSubmission($serviceId, $senderId, $recipientId, floatval($_POST['custom_offer_amount']));
    }
    else if (isset($_POST['offer_action']) && isset($_POST['offer_id'])) {
        $controller->handleOfferAction($_POST['offer_id'], $_POST['offer_action']);
    }
    
    // Redirect to avoid form resubmission
    header("Location: chat.php?user_id=$recipientId" . ($serviceId ? "&service_id=$serviceId" : ""));
    exit();
}

// Get data for display
$messages = $controller->getMessages($senderId, $recipientId, $serviceId);
$offers = $controller->getOffers($serviceId, $senderId, $recipientId);

// Determine if current user is an author of the service
$isAuthor = false;
if ($serviceId) {
    // Use the controller to check if the user is a service author
    $isAuthor = $controller->checkServiceAuthor($serviceId, $senderId);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat with <?= htmlspecialchars($recipientUsername) ?></title>
    <link rel="stylesheet" href="../assets/css/chat/chat.css">
    <link rel="stylesheet" href="../assets/css/chat/chat_header.css">
    <link rel="stylesheet" href="../assets/css/chat/chat_common.css">
</head>
<body>
    <div class="chat-container">
        <?php include __DIR__ . '/../templates/chat/chat_header.php'; ?>

        <div class="chat-messages" id="messagesContainer">
            <?php include __DIR__ . '/../templates/chat/message.php'; ?>
            <?php include __DIR__ . '/../templates/chat/offer.php'; ?>
        </div>

        <div class="chat-input-area">
            <!-- Message Input Form (kept in main file) -->
            <form method="POST" class="message-form">
                <textarea name="message" placeholder="Type your message..." required></textarea>
                <button type="submit">Send</button>
            </form>
            
            <!-- Offer Form (kept in main file) -->
            <?php if ($serviceId): ?>
                <button class="offer-toggle-btn" onclick="toggleOfferForm()">
                    Send Custom Offer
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