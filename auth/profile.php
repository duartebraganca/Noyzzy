<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$pdo = new PDO('sqlite:../database/database.db');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$userId = $_GET['id'] ?? $_SESSION['user']['id']; 

// Promote to Admin 
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['promote_to_admin']) && $_SESSION['user']['role'] === 'admin' && $_SESSION['user']['id'] !== $userId) {
    $stmt = $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = ?");
    $stmt->execute([$userId]);
    header("Location: profile.php?id=$userId");
    exit();
}

$stmt = $pdo->prepare("SELECT name, username, email, created_at, profile_picture, role FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo "User not found.";
    exit();
}

$name = $user['name'] ?? '';
$username = $user['username'] ?? '';
$email = $user['email'] ?? '';
$createdAt = $user['created_at'] ?? '';
$profilePicture = $user['profile_picture'] ?? '';
$role = $user['role'] ?? ''; 

// Fetch services where user is a listed musician
$serviceStmt = $pdo->prepare("
    SELECT s.id, s.title, s.genre, s.created_at
    FROM services s
    JOIN service_musicians sm ON sm.service_id = s.id
    WHERE sm.musician_id = ?
    ORDER BY s.created_at DESC
");
$serviceStmt->execute([$userId]);
$services = $serviceStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Profile</title>
    <link rel="stylesheet" href="../styles/profile.css">
</head>
<body>
    <h1>Profile</h1>
    <div class="profile-container">
        <img src="/uploads/profile_pictures/<?= htmlspecialchars($profilePicture) ?>" 
             onerror="this.onerror=null; this.src='<?= htmlspecialchars($profilePicture) ?>'" 
             alt="Profile Picture" class="profile-picture" width="100" height="100">

        <?php if ($_SESSION['user']['role'] === 'admin' && $role !== 'admin'): ?>
            <form method="POST" action="">
                <button type="submit" name="promote_to_admin" class="admin-button">Promote to Admin</button>
            </form>
        <?php endif; ?>

        <p><strong>Name:</strong> <?= htmlspecialchars($name) ?></p>
        <p><strong>Username:</strong> <?= htmlspecialchars($username) ?></p>
        <p><strong>Email:</strong> <?= htmlspecialchars($email) ?></p>
        <p><strong>Account Created:</strong> <?= htmlspecialchars($createdAt) ?></p>
    </div>

    <div>
        <a href="logout.php"><button type="button">Logout</button></a>
    </div>

    <?php if ($userId == $_SESSION['user']['id']): ?>
        <div>
            <a href="edit_profile.php"><button type="button">Edit Profile</button></a>
        </div>
    <?php endif; ?>

    <?php if (!empty($services)): ?>
        <h2>Listed Services</h2>
        <ul>
            <?php foreach ($services as $service): ?>
                <li>
                    <strong><?= htmlspecialchars($service['title']) ?></strong> (<?= htmlspecialchars($service['genre']) ?>) — <?= htmlspecialchars($service['created_at']) ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</body>
</html>
