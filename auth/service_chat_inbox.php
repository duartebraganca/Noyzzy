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
    SELECT DISTINCT user_id FROM (
        SELECT 
            CASE
                WHEN sender_id = :author THEN recipient_id
                ELSE sender_id
            END AS user_id
        FROM messages
        WHERE service_id = :service_id AND (sender_id = :author OR recipient_id = :author)
          AND user_id != :author
        UNION
        SELECT 
            CASE
                WHEN sender_id = :author THEN recipient_id
                ELSE sender_id
            END AS user_id
        FROM custom_offers
        WHERE service_id = :service_id AND (sender_id = :author OR recipient_id = :author)
          AND user_id != :author
    )
");
$stmt->execute(['service_id' => $serviceId, 'author' => $userId]);
$users = $stmt->fetchAll(PDO::FETCH_COLUMN);

?>
<!DOCTYPE html>
<html>
<head><title>Service Chat Inbox</title></head>
<body>
    <h1>Chats for Service #<?= htmlspecialchars($serviceId) ?></h1>
    <?php if (empty($users)): ?>
        <p>No users have messaged you or sent offers about this service yet.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($users as $uid): ?>
                <li>
                    <a href="chat.php?user_id=<?= htmlspecialchars($uid) ?>&service_id=<?= htmlspecialchars($serviceId) ?>">
                        Chat with User #<?= htmlspecialchars($uid) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <a href="homepage.php"><button>Back</button></a>
</body>
</html>