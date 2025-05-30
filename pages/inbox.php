<?php
session_start();
require_once __DIR__ . '/../controller/InboxController.php';

// Authentication check
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION['user']['id'];
$serviceId = $_GET['service_id'] ?? null;

// Initialize controller
$controller = new InboxController();

// Validate service ID
if (!$serviceId) {
    echo "Invalid service.";
    exit();
}

// Check if user is authorized to view this inbox
if (!$controller->isServiceAuthor($serviceId, $userId)) {
    header("Location: homepage.php");
    exit();
}

// Get conversations for this service
$conversations = $controller->getServiceConversations($serviceId, $userId);

// Get service title for display
$serviceInfo = $controller->getServiceInfo($serviceId);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Chat Inbox</title>
    <link rel="stylesheet" href="../assets/css/chat/chat_common.css">
    <link rel="stylesheet" href="../assets/css/chat/chat_header.css">
    <link rel="stylesheet" href="../assets/css/chat/inbox.css">
    
</head>
<body>
    <div class="container">
        <div class="header">
            <button class="back-btn" onclick="location.href='homepage.php'">Back</button>
            <h1>Service Conversations</h1>
            <div class="service-id">
                <?= htmlspecialchars($serviceInfo['title'] ?? "Service #$serviceId") ?>
            </div>
        </div>
        
        <div class="inbox-header">
            <div class="inbox-title">
                Active Conversations <span class="conversation-count"><?= count($conversations) ?></span>
            </div>
        </div>
        
        <div class="conversations-list">
            <?php if (empty($conversations)): ?>
                <div class="no-conversations">
                    <p>No conversations yet for this service.</p>
                    <p>Users will appear here once they message you or send offers.</p>
                </div>
            <?php else: ?>
                <?php foreach ($conversations as $conv): ?>
                    <div class="conversation" onclick="location.href='chat.php?user_id=<?= htmlspecialchars($conv['user_id']) ?>&service_id=<?= htmlspecialchars($serviceId) ?>&inbox=1'">
                        <div class="conversation-details">
                            <div class="conversation-header">
                                <div class="username"><?= htmlspecialchars($conv['username']) ?></div>
                                <div class="timestamp"><?= $controller->formatTimestamp($conv['last_interaction']) ?></div>
                            </div>
                            <div class="interaction-stats">
                                <div class="stat">
                                    <i class="fas fa-comment"></i>
                                    <?= $conv['message_count'] ?> messages
                                </div>
                                <div class="stat">
                                    <i class="fas fa-tag"></i>
                                    <?= $conv['offer_count'] ?> offers
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>