<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}
$pdo = new PDO('sqlite:../database/database.db');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$serviceId = $_GET['service_id'] ?? null;
$userId = $_SESSION['user']['id'];

if (!$serviceId) {
    echo "Invalid service.";
    exit();
}

// Check if user is an author of this service
$stmt = $pdo->prepare("SELECT 1 FROM service_musicians WHERE service_id = ? AND musician_id = ?");
$stmt->execute([$serviceId, $userId]);
if (!$stmt->fetch()) {
    header("Location: chat.php?service_id=" . urlencode($serviceId));
    exit();
}

// Get all users who have messaged or have custom offers about this service
$stmt = $pdo->prepare("
    SELECT 
        conversations.user_id,
        users.username,
        MAX(COALESCE(last_message.sent_at, last_offer.created_at)) AS last_interaction,
        message_counts.count AS message_count,
        offer_counts.count AS offer_count
    FROM (
        SELECT 
            CASE WHEN sender_id = :author THEN recipient_id ELSE sender_id END AS user_id
        FROM messages
        WHERE service_id = :service_id AND (sender_id = :author OR recipient_id = :author)
        UNION
        SELECT 
            CASE WHEN sender_id = :author THEN recipient_id ELSE sender_id END AS user_id
        FROM custom_offers
        WHERE service_id = :service_id AND (sender_id = :author OR recipient_id = :author)
    ) AS conversations
    JOIN users ON users.id = conversations.user_id
    LEFT JOIN (
        SELECT 
            CASE WHEN sender_id = :author THEN recipient_id ELSE sender_id END AS user_id,
            MAX(sent_at) as sent_at
        FROM messages 
        WHERE service_id = :service_id AND (sender_id = :author OR recipient_id = :author)
        GROUP BY user_id
    ) AS last_message ON last_message.user_id = conversations.user_id
    LEFT JOIN (
        SELECT 
            CASE WHEN sender_id = :author THEN recipient_id ELSE sender_id END AS user_id,
            MAX(created_at) as created_at
        FROM custom_offers
        WHERE service_id = :service_id AND (sender_id = :author OR recipient_id = :author)
        GROUP BY user_id
    ) AS last_offer ON last_offer.user_id = conversations.user_id
    LEFT JOIN (
        SELECT 
            CASE WHEN sender_id = :author THEN recipient_id ELSE sender_id END AS user_id,
            COUNT(*) as count
        FROM messages
        WHERE service_id = :service_id AND (sender_id = :author OR recipient_id = :author)
        GROUP BY user_id
    ) AS message_counts ON message_counts.user_id = conversations.user_id
    LEFT JOIN (
        SELECT 
            CASE WHEN sender_id = :author THEN recipient_id ELSE sender_id END AS user_id,
            COUNT(*) as count
        FROM custom_offers
        WHERE service_id = :service_id AND (sender_id = :author OR recipient_id = :author)
        GROUP BY user_id
    ) AS offer_counts ON offer_counts.user_id = conversations.user_id
    GROUP BY conversations.user_id
    ORDER BY last_interaction DESC
");
$stmt->execute(['service_id' => $serviceId, 'author' => $userId]);
$conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Chat Inbox</title>

</head>
<body>
    <div class="container">
        <div class="header">
            <button class="back-btn" onclick="location.href='homepage.php'">Back</button>
            <h1>Service Conversations</h1>
            <div class="service-id">Service #<?= htmlspecialchars($serviceId) ?></div>
            <link rel="stylesheet" href="../assets/css/inbox.css">
        </div>
        
        <div class="inbox-header">
            <div class="inbox-title">
                Active Conversations <span class="conversation-count"><?= count($conversations) ?></span>
            </div>
        </div>
        
        <div class="conversations-list">
            <?php if (empty($conversations)): ?>
                <div class="no-conversations">
                    <div class="no-conversations-icon">💬</div>
                    <p>No conversations yet for this service.</p>
                    <p>Users will appear here once they message you or send offers.</p>
                    <button class="action-btn" onclick="location.href='homepage.php'">Back to Home</button>
                </div>
            <?php else: ?>
                <?php foreach ($conversations as $conv): 
                    $lastInteraction = new DateTime($conv['last_interaction']);
                    $now = new DateTime();
                    $interval = $now->diff($lastInteraction);
                    
                    if ($interval->days == 0) {
                        $timeDisplay = "Today, " . $lastInteraction->format('H:i');
                    } elseif ($interval->days == 1) {
                        $timeDisplay = "Yesterday, " . $lastInteraction->format('H:i');
                    } else {
                        $timeDisplay = $lastInteraction->format('M j, H:i');
                    }
                ?>
                    <div class="conversation" onclick="location.href='chat.php?user_id=<?= htmlspecialchars($conv['user_id']) ?>&service_id=<?= htmlspecialchars($serviceId) ?>'">
                        <div class="conversation-details">
                            <div class="conversation-header">
                                <div class="username"><?= htmlspecialchars($conv['username']) ?></div>
                                <div class="timestamp"><?= $timeDisplay ?></div>
                            </div>
                            <div class="interaction-stats">
                                <div class="stat">
                                    <div class="stat-icon messages-icon"></div>
                                    <?= $conv['message_count'] ?> messages
                                </div>
                                <div class="stat">
                                    <div class="stat-icon offers-icon"></div>
                                    <?= $conv['offer_count'] ?> offers
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <div class="footer">
            <button class="action-btn" onclick="location.href='homepage.php'">Back to Homepage</button>
        </div>
    </div>

    <script>
        // Add visual feedback on conversation click
        document.querySelectorAll('.conversation').forEach(item => {
            item.addEventListener('click', function() {
                this.style.backgroundColor = '#e3f2fd';
                setTimeout(() => {
                    window.location.href = this.getAttribute('onclick').match(/'([^']+)'/)[1];
                }, 200);
            });
        });
    </script>
</body>
</html>