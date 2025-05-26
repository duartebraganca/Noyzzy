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

// Handle admin actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_SESSION['user']['role'] === 'admin') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'remove_user':
                if (isset($_POST['user_id']) && $_POST['user_id'] != $_SESSION['user']['id']) {
                    try {
                        // Start transaction
                        $pdo->beginTransaction();
                        
                        // Delete user's services
                        $stmt = $pdo->prepare("DELETE FROM services WHERE id IN (SELECT service_id FROM service_musicians WHERE musician_id = ?)");
                        $stmt->execute([$_POST['user_id']]);
                        
                        // Delete user's service_musicians entries
                        $stmt = $pdo->prepare("DELETE FROM service_musicians WHERE musician_id = ?");
                        $stmt->execute([$_POST['user_id']]);
                        
                        // Delete user's purchases
                        $stmt = $pdo->prepare("DELETE FROM purchases WHERE client_id = ? OR service_id IN (SELECT service_id FROM service_musicians WHERE musician_id = ?)");
                        $stmt->execute([$_POST['user_id'], $_POST['user_id']]);
                        
                        // Delete user's messages
                        $stmt = $pdo->prepare("DELETE FROM messages WHERE sender_id = ? OR recipient_id = ?");
                        $stmt->execute([$_POST['user_id'], $_POST['user_id']]);
                        
                        // Delete user's musician profile
                        $stmt = $pdo->prepare("DELETE FROM musician_profiles WHERE user_id = ?");
                        $stmt->execute([$_POST['user_id']]);
                        
                        // Finally, delete the user
                        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                        $stmt->execute([$_POST['user_id']]);
                        
                        $pdo->commit();
                        header("Location: homepage.php?success=user_removed");
                        exit();
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        echo "<p>Error removing user: " . htmlspecialchars($e->getMessage()) . "</p>";
                    }
                }
                break;

            case 'remove_service':
                if (isset($_POST['service_id'])) {
                    try {
                        // Start transaction
                        $pdo->beginTransaction();
                        
                        // Delete service's purchases
                        $stmt = $pdo->prepare("DELETE FROM purchases WHERE service_id = ?");
                        $stmt->execute([$_POST['service_id']]);
                        
                        // Delete service's musicians
                        $stmt = $pdo->prepare("DELETE FROM service_musicians WHERE service_id = ?");
                        $stmt->execute([$_POST['service_id']]);
                        
                        // Delete service's messages
                        $stmt = $pdo->prepare("DELETE FROM messages WHERE service_id = ?");
                        $stmt->execute([$_POST['service_id']]);
                        
                        // Finally, delete the service
                        $stmt = $pdo->prepare("DELETE FROM services WHERE id = ?");
                        $stmt->execute([$_POST['service_id']]);
                        
                        $pdo->commit();
                        header("Location: profile.php?id=" . $userId . "&success=service_removed");
                        exit();
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        echo "<p>Error removing service: " . htmlspecialchars($e->getMessage()) . "</p>";
                    }
                }
                break;

            case 'remove_genre':
                if (isset($_POST['genre_id'])) {
                    try {
                        // Start transaction
                        $pdo->beginTransaction();
                        
                        // Update services to remove genre reference
                        $stmt = $pdo->prepare("UPDATE services SET genre_id = NULL WHERE genre_id = ?");
                        $stmt->execute([$_POST['genre_id']]);
                        
                        // Delete the genre
                        $stmt = $pdo->prepare("DELETE FROM genres WHERE id = ?");
                        $stmt->execute([$_POST['genre_id']]);
                        
                        $pdo->commit();
                        header("Location: profile.php?id=" . $userId . "&success=genre_removed");
                        exit();
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        echo "<p>Error removing genre: " . htmlspecialchars($e->getMessage()) . "</p>";
                    }
                }
                break;
        }
    }
}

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
            header("Location: profile.php?id=" . $userId . "&success=genre_added");
            exit();
        } catch (PDOException $e) {
            echo "<p>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    }
}

// Handle becoming a musician
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['become_musician'])) {
    try {
        $pdo->beginTransaction();
        
        // Update user role to musician
        $stmt = $pdo->prepare("UPDATE users SET role = 'musician' WHERE id = ?");
        $stmt->execute([$userId]);
        
        // Create empty musician profile
        $stmt = $pdo->prepare("INSERT INTO musician_profiles (user_id, bio, location, genres, instruments) VALUES (?, '', '', '[]', '[]')");
        $stmt->execute([$userId]);
        
        $pdo->commit();
        
        // Update session data
        $_SESSION['user']['role'] = 'musician';
        
        header("Location: edit_profile.php?success=became_musician");
        exit();
    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<p>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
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

        <?php if ($user['role'] === 'client' && $userId === $_SESSION['user']['id']): ?>
            <form method="POST" action="profile.php" style="display: inline;">
                <button type="submit" name="become_musician" class="become-musician-btn">Become a Musician</button>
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
        <div class="admin-section">
            <h2>Admin Actions</h2>
            
            <!-- Remove User -->
            <div class="admin-action">
                <form method="POST" action="" onsubmit="return confirm('Are you sure you want to remove this user? This action cannot be undone.');">
                    <input type="hidden" name="action" value="remove_user">
                    <input type="hidden" name="user_id" value="<?= htmlspecialchars($userId) ?>">
                    <button type="submit" name="remove_user" class="danger-button">Remove User</button>
                </form>
            </div>

            <!-- Remove Service -->
            <?php if ($user['role'] === 'musician'): ?>
                <div class="admin-action">
                    <h3>Remove Service</h3>
                    <form method="POST" action="" onsubmit="return confirm('Are you sure you want to remove this service? This action cannot be undone.');">
                        <input type="hidden" name="action" value="remove_service">
                        <select name="service_id" required>
                            <option value="">Select a service</option>
                            <?php foreach ($services as $service): ?>
                                <option value="<?= htmlspecialchars($service['id']) ?>">
                                    <?= htmlspecialchars($service['title']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" name="remove_service" class="danger-button">Remove Service</button>
                    </form>
                </div>
            <?php endif; ?>

            <!-- Manage Genres -->
            <div class="admin-action">
                <h3>Manage Genres</h3>
                <form method="POST" action="">
                    <label for="new_genre">Add New Genre:</label>
                    <input type="text" id="new_genre" name="new_genre" placeholder="Enter genre name" required>
                    <button type="submit" name="add_genre">Add Genre</button>
                </form>

                <form method="POST" action="" onsubmit="return confirm('Are you sure you want to remove this genre? This action cannot be undone.');">
                    <input type="hidden" name="action" value="remove_genre">
                    <select name="genre_id" required>
                        <option value="">Select a genre</option>
                        <?php
                        $stmt = $pdo->query("SELECT id, name FROM genres ORDER BY name ASC");
                        $genres = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        foreach ($genres as $genre):
                        ?>
                            <option value="<?= htmlspecialchars($genre['id']) ?>">
                                <?= htmlspecialchars($genre['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" name="remove_genre" class="danger-button">Remove Genre</button>
                </form>
            </div>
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
