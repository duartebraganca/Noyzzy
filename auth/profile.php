<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$pdo = new PDO('sqlite:../database/database.db');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$userId = null;
if (isset($_GET['id'])) {
    $userId = $_GET['id'];
} elseif (isset($_GET['username'])) {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$_GET['username']]);
    $userId = $stmt->fetchColumn();
}
if (!$userId) {
    // handle error
}

$userId = $_GET['id'] ?? $_SESSION['user']['id'];
$activeTab = $_GET['tab'] ?? 'ongoing';

    // Promote to Admin 
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['promote_to_admin']) && $_SESSION['user']['role'] === 'admin' && $_SESSION['user']['id'] !== $userId) {
        $stmt = $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = ?");
        $stmt->execute([$userId]);
        header("Location: profile.php?id=$userId");
        exit();
    }

    // Handle adding a new genre
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_genre'])) {
        $newGenre = trim($_POST['new_genre']);
        if (!empty($newGenre)) {
            $stmt = $pdo->prepare("INSERT INTO genres (name) VALUES (?)");
            try {
                $stmt->execute([$newGenre]);
                echo "<p>Genre '$newGenre' added successfully!</p>";
            } catch (PDOException $e) {
                echo "<p>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
            }
        }
    }

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo "User not found.";
    exit();
}

// Fetch musician profile if user is a musician
$musicianProfile = null;
if ($user['role'] === 'musician') {
    $stmt = $pdo->prepare("SELECT * FROM musician_profiles WHERE user_id = ?");
    $stmt->execute([$userId]);
    $musicianProfile = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Fetch services based on the active tab
$services = [];
if ($user['role'] === 'musician') {
    switch ($activeTab) {
        case 'ongoing':
            $stmt = $pdo->prepare("
                SELECT s.*, g.name as genre_name,
                    GROUP_CONCAT(u.name || ' (' || u.username || ')', ', ') AS musician_names,
                    (SELECT COUNT(*) FROM purchases p WHERE p.service_id = s.id) as total_purchases,
                    (SELECT COUNT(*) FROM purchases p WHERE p.service_id = s.id AND p.status = 'completed') as completed_purchases,
                    (SELECT COUNT(*) FROM purchases p WHERE p.service_id = s.id AND p.status = 'pending') as pending_purchases
                FROM services s
                LEFT JOIN genres g ON s.genre_id = g.id
                LEFT JOIN service_musicians sm ON s.id = sm.service_id
                LEFT JOIN users u ON sm.musician_id = u.id
                WHERE sm.musician_id = ? AND s.available = TRUE
                GROUP BY s.id
                ORDER BY s.created_at DESC
            ");
            break;
        case 'finished':
            $stmt = $pdo->prepare("
                SELECT s.*, g.name as genre_name,
                    GROUP_CONCAT(u.name || ' (' || u.username || ')', ', ') AS musician_names,
                    (SELECT COUNT(*) FROM purchases p WHERE p.service_id = s.id) as total_purchases,
                    (SELECT COUNT(*) FROM purchases p WHERE p.service_id = s.id AND p.status = 'completed') as completed_purchases,
                    (SELECT COUNT(*) FROM purchases p WHERE p.service_id = s.id AND p.status = 'pending') as pending_purchases
                FROM services s
                LEFT JOIN genres g ON s.genre_id = g.id
                LEFT JOIN service_musicians sm ON s.id = sm.service_id
                LEFT JOIN users u ON sm.musician_id = u.id
                WHERE sm.musician_id = ? AND s.available = FALSE
                GROUP BY s.id
                ORDER BY s.created_at DESC
            ");
            break;
        case 'purchased':
            $stmt = $pdo->prepare("
                SELECT s.*, g.name as genre_name,
                    GROUP_CONCAT(u.name || ' (' || u.username || ')', ', ') AS musician_names,
                    p.purchase_date, p.status as purchase_status
                FROM purchases p
                JOIN services s ON p.service_id = s.id
                LEFT JOIN genres g ON s.genre_id = g.id
                LEFT JOIN service_musicians sm ON s.id = sm.service_id
                LEFT JOIN users u ON sm.musician_id = u.id
                WHERE p.client_id = ?
                GROUP BY s.id
                ORDER BY p.purchase_date DESC
            ");
            break;
    }
    $stmt->execute([$userId]);
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // For clients, show purchased services
    $stmt = $pdo->prepare("
        SELECT s.*, g.name as genre_name,
            GROUP_CONCAT(u.name || ' (' || u.username || ')', ', ') AS musician_names,
            p.purchase_date, p.status as purchase_status
        FROM purchases p
        JOIN services s ON p.service_id = s.id
        LEFT JOIN genres g ON s.genre_id = g.id
        LEFT JOIN service_musicians sm ON s.id = sm.service_id
        LEFT JOIN users u ON sm.musician_id = u.id
        WHERE p.client_id = ?
        GROUP BY s.id
        ORDER BY p.purchase_date DESC
    ");
    $stmt->execute([$userId]);
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($user['name']) ?>'s Profile</title>
    <link rel="stylesheet" href="../styles/profile.css">

</head>
<body>
    <h1><?= htmlspecialchars($user['name']) ?> (<?= htmlspecialchars($user['username']) ?>)</h1>
    <div class="profile-container">
        <img src="/uploads/profile_pictures/<?= htmlspecialchars($user['profile_picture']) ?>" 
             onerror="this.onerror=null; this.src='<?= htmlspecialchars($user['profile_picture']) ?>'" 
             alt="Profile Picture" class="profile-picture" width="100" height="100">

        <?php if ($_SESSION['user']['role'] === 'admin' && $user['role'] !== 'admin'): ?>
            <form method="POST" action="">
                <button type="submit" name="promote_to_admin" class="admin-button">Promote to Admin</button>
            </form>
        <?php endif; ?>

        <p><strong>Name:</strong> <?= htmlspecialchars($user['name']) ?></p>
        <p><strong>Username:</strong> <?= htmlspecialchars($user['username']) ?></p>
        <p><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></p>
        <p><strong>Account Created:</strong> <?= htmlspecialchars($user['created_at']) ?></p>
        <p><strong>Role:</strong> <?= htmlspecialchars($user['role']) ?></p>
        <?php if ($user['role'] === 'musician'): ?>
            <p><strong>Rating:</strong> 
                <?php if ($user['rating'] > 0): ?>
                    <?= number_format($user['rating'], 1) ?>/5.0
                <?php else: ?>
                    No ratings yet
                <?php endif; ?>
            </p>
        <?php endif; ?>
    </div>

    <?php if ($_SESSION['user']['id'] != $user['id']): ?>
        <a href="chat.php?user_id=<?= htmlspecialchars($user['id']) ?>">
            <button type="button">Chat with <?= htmlspecialchars($user['username']) ?></button>
        </a>
    <?php endif; ?>

    <div>
        <a href="logout.php"><button type="button">Logout</button></a>
    </div>

    <?php if ($userId == $_SESSION['user']['id']): ?>
    <div>
        <a href="edit_profile.php">
            <button type="button">Edit Profile</button>
        </a>
    </div>
    <?php endif; ?>
    <!-- Manage Genres -->
    <?php if ($_SESSION['user']['role'] === 'admin'): ?>
        <div>
            <h2>Manage Genres</h2>
            <form method="POST" action="">
                <label for="new_genre">Add New Genre:</label>
                <input type="text" id="new_genre" name="new_genre" placeholder="Enter genre name" required>
                <button type="submit" name="add_genre">Add Genre</button>
            </form>
        </div>
    <?php endif; ?>

    <div>
        <a href="homepage.php">
            <button type="button">Home Page</button>
        </a>
    </div>   

    <?php if ($musicianProfile): ?>
        <p><strong>Bio:</strong> <?= htmlspecialchars($musicianProfile['bio']) ?></p>
        <p><strong>Location:</strong> <?= htmlspecialchars($musicianProfile['location']) ?></p>
        <p><strong>Genres:</strong>
            <?php
            $genres = json_decode($musicianProfile['genres'], true);
            echo $genres ? htmlspecialchars(implode(', ', $genres)) : '—';
            ?>
        </p>
        <p><strong>Instruments:</strong>
            <?php
            $instruments = json_decode($musicianProfile['instruments'], true);
            echo $instruments ? htmlspecialchars(implode(', ', $instruments)) : '—';
            ?>
        </p>
    <?php endif; ?>

    <?php if ($user['role'] === 'musician'): ?>
        <div class="tab-buttons">
            <a href="?id=<?= $userId ?>&tab=ongoing" class="tab-button <?= $activeTab === 'ongoing' ? 'active' : '' ?>">
                Active Services
            </a>
            <a href="?id=<?= $userId ?>&tab=finished" class="tab-button <?= $activeTab === 'finished' ? 'active' : '' ?>">
                Finished Services
            </a>
            <a href="?id=<?= $userId ?>&tab=purchased" class="tab-button <?= $activeTab === 'purchased' ? 'active' : '' ?>">
                Purchased Events
            </a>
        </div>
    <?php else: ?>
        <div class="tab-buttons">
            <a href="?id=<?= $userId ?>&tab=purchased" class="tab-button active">
                Purchased Events
            </a>
        </div>
    <?php endif; ?>

    <div class="services-list">
        <?php if (!empty($services)): ?>
            <?php foreach ($services as $service): ?>
                <div class="service-card">
                    <h3>
                        <a href="service.php?id=<?= htmlspecialchars($service['id']) ?>">
                            <?= htmlspecialchars($service['title']) ?>
                        </a>
                    </h3>
                    <p><?= htmlspecialchars($service['description']) ?></p>
                    <p>Genre: <?= htmlspecialchars($service['genre_name']) ?></p>
                    <p>Price: €<?= htmlspecialchars($service['price_per_hour']) ?>/hour</p>
                    <?php if ($user['role'] === 'musician' && $activeTab === 'purchased'): ?>
                        <p>Purchase Date: <?= htmlspecialchars($service['purchase_date']) ?></p>
                        <p>Status: 
                            <span style="color: <?= $service['purchase_status'] === 'completed' ? 'green' : 'orange' ?>">
                                <?= htmlspecialchars($service['purchase_status']) ?>
                            </span>
                        </p>
                    <?php elseif ($user['role'] === 'client'): ?>
                        <p>Status: 
                            <span style="color: <?= $service['purchase_status'] === 'completed' ? 'green' : 'orange' ?>">
                                <?= htmlspecialchars($service['purchase_status']) ?>
                            </span>
                        </p>
                        <p>Purchase Date: <?= htmlspecialchars($service['purchase_date']) ?></p>
                    <?php else: ?>
                        <p>Status: 
                            <?php if ($service['total_purchases'] > 0): ?>
                                <span style="color: <?= $service['completed_purchases'] > 0 ? 'green' : 'orange' ?>">
                                    <?= $service['completed_purchases'] > 0 ? 'Completed' : 'Pending' ?>
                                </span>
                            <?php else: ?>
                                <span style="color: gray">No purchases yet</span>
                            <?php endif; ?>
                        </p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p>No events found.</p>
        <?php endif; ?>
    </div>
</body>
</html>
