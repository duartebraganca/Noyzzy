<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}
$pdo = new PDO('sqlite:../database/database.db');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$recipientId = $_GET['user_id'] ?? null;
$serviceId = $_GET['service_id'] ?? null; // optional, for service-specific chat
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
    $musicianIds = $row && $row['musician_ids'] ? explode(',', $row['musician_ids']) : [];
    // Allow if the logged-in user is the sender, recipient, or a musician in the service
    if (
        $senderId == $_SESSION['user']['id'] ||
        $recipientId == $_SESSION['user']['id'] ||
        in_array($_SESSION['user']['id'], $musicianIds)
    ) {
        $allowed = true;
    }
} else {
    // General chat: allow if user is sender or recipient
    if ($senderId == $_SESSION['user']['id'] || $recipientId == $_SESSION['user']['id']) {
        $allowed = true;
    }
}

if (!$allowed) {
    echo "Invalid chat.";
    exit();
}

// Handle sending a message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['message'])) {
    $content = trim($_POST['message']);
    if ($content !== '') {
        $stmt = $pdo->prepare("INSERT INTO messages (sender_id, recipient_id, service_id, content) VALUES (?, ?, ?, ?)");
        $stmt->execute([$senderId, $recipientId, $serviceId, $content]);
    }
    header("Location: chat.php?user_id=$recipientId" . ($serviceId ? "&service_id=$serviceId" : ""));
    exit();
}

// Fetch messages between these two users (filtered by service or general chat)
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Chat</title>
</head>
<body>
    <h1>Chat with User #<?= htmlspecialchars($recipientId) ?></h1>
    <div style="border:1px solid #ccc; padding:10px; max-width:400px; height:300px; overflow-y:auto;">
        <?php foreach ($messages as $msg): ?>
            <div>
                <strong><?= htmlspecialchars($msg['sender_username']) ?>:</strong>
                <?= nl2br(htmlspecialchars($msg['content'])) ?>
                <small style="color:gray;"><?= htmlspecialchars($msg['sent_at']) ?></small>
            </div>
        <?php endforeach; ?>
    </div>
    <form method="POST" style="margin-top:10px;">
        <textarea name="message" rows="2" cols="40" required></textarea><br>
        <button type="submit">Send</button>
    </form>
    <a href="homepage.php"><button>Back</button></a>
</body>
</html>