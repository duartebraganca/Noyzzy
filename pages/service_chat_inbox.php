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
    echo "You are not an author of this service.";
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
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            padding: 20px;
            color: #333;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        /* Header styles */
        .header {
            background: linear-gradient(90deg, #c34542 0%, #dfe09d 100%);
            color: white;
            padding: 20px;
            text-align: center;
            position: relative;
        }
        
        .header h1 {
            font-size: 1.8rem;
            font-weight: 500;
            margin-bottom: 5px;
        }
        
        .service-id {
            background: rgba(255, 255, 255, 0.2);
            padding: 5px 12px;
            border-radius: 20px;
            display: inline-block;
            font-size: 0.9rem;
        }
        
        .back-btn {
            position: absolute;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            cursor: pointer;
            font-weight: 500;
            display: flex;
            align-items: center;
            transition: all 0.3s ease;
        }
        
        .back-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-50%) translateX(-2px);
        }
        
        /* Inbox header */
        .inbox-header {
            padding: 15px 20px;
            background: #f8f9fc;
            border-bottom: 1px solid #eaeef5;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .inbox-title {
            font-size: 1.2rem;
            font-weight: 500;
            color: #444;
        }
        
        .conversation-count {
            background: #c34542;
            color: white;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            margin-left: 8px;
        }
        
        /* Conversations list */
        .conversations-list {
            padding: 0;
        }
        
        .conversation {
            display: flex;
            padding: 20px;
            border-bottom: 1px solid #eee;
            transition: all 0.3s;
            cursor: pointer;
            position: relative;
        }
        
        .conversation:hover {
            background-color: #f9fafc;
            transform: translateY(-2px);
        }
        
        .conversation:last-child {
            border-bottom: none;
        }
    
        
        .conversation-details {
            flex: 1;
            min-width: 0;
        }
        
        .conversation-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }
        
        .username {
            font-weight: 600;
            font-size: 1.1rem;
            color: #444;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .timestamp {
            color: #888;
            font-size: 0.85rem;
            flex-shrink: 0;
            margin-left: 10px;
        }
        
        .interaction-stats {
            display: flex;
            gap: 15px;
            margin-top: 8px;
        }
        
        .stat {
            display: flex;
            align-items: center;
            font-size: 0.85rem;
            color: #666;
        }
        
        .stat-icon {
            width: 18px;
            height: 18px;
            margin-right: 5px;
            background-size: contain;
            background-repeat: no-repeat;
        }
        
        .messages-icon {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%236a11cb'%3E%3Cpath d='M20 2H4c-1.1 0-1.99.9-1.99 2L2 22l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm-2 12H6v-2h12v2zm0-3H6V9h12v2zm0-3H6V6h12v2z'/%3E%3C/svg%3E");
        }
        
        .offers-icon {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%2328a745'%3E%3Cpath d='M11.8 10.9c-2.27-.59-3-1.2-3-2.15 0-1.09 1.01-1.85 2.7-1.85 1.78 0 2.44.85 2.5 2.1h2.21c-.07-1.72-1.12-3.3-3.21-3.81V3h-3v2.16c-1.94.42-3.5 1.68-3.5 3.61 0 2.31 1.91 3.46 4.7 4.13 2.5.6 3 1.48 3 2.41 0 .69-.49 1.79-2.7 1.79-2.06 0-2.87-.92-2.98-2.1h-2.2c.12 2.19 1.76 3.42 3.68 3.83V21h3v-2.15c1.95-.37 3.5-1.5 3.5-3.55 0-2.84-2.43-3.81-4.7-4.4z'/%3E%3C/svg%3E");
        }
        
        .no-conversations {
            text-align: center;
            padding: 50px 20px;
            color: #666;
        }
        
        .no-conversations-icon {
            font-size: 3rem;
            margin-bottom: 20px;
            color: #c3cfe2;
        }
        
        .no-conversations p {
            margin-bottom: 20px;
            font-size: 1.1rem;
        }
        
        .action-btn {
            background: #c34542;
            color: white;
            border: none;
            border-radius: 25px;
            padding: 10px 25px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
            display: inline-block;
            text-decoration: none;
        }
        
        .action-btn:hover {
            background: #c34542;
            transform: translateY(-2px);
        }
        
        /* Footer */
        .footer {
            padding: 20px;
            text-align: center;
            background: #f8f9fc;
            border-top: 1px solid #eaeef5;
        }
        
        /* Responsive adjustments */
        @media (max-width: 600px) {
            .header h1 {
                font-size: 1.4rem;
                padding-right: 60px;
            }
            
            .conversation {
                padding: 15px;
            }
            
            .conversation-header {
                flex-direction: column;
            }
            
            .timestamp {
                margin-left: 0;
                margin-top: 5px;
            }
            
            .interaction-stats {
                flex-direction: column;
                gap: 5px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <button class="back-btn" onclick="location.href='homepage.php'">Back</button>
            <h1>Service Conversations</h1>
            <div class="service-id">Service #<?= htmlspecialchars($serviceId) ?></div>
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