<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

require_once __DIR__ . '/../controller/ProfileController.php';

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$loggedInUserId = $_SESSION['user']['id'];

// Get the ID of the profile we're viewing (either from URL or default to logged-in user)
$userId = $_GET['id'] ?? $loggedInUserId;
$activeTab = $_GET['tab'] ?? 'ongoing';

// Initialize controller 
$controller = new ProfileController();

// Get profile data
try {
    $user = $controller->getUserProfile($userId);
    if (!$user) {
        throw new Exception("User not found");
    }

    $musicianProfile = ($user['role'] === 'musician') 
        ? $controller->getMusicianProfile($userId) 
        : null;

    $services = $controller->getUserServices($userId, $user['role'], $activeTab);
    $genres = $controller->getAllGenres();

} catch (Exception $e) {
    // Handle errors gracefully
    error_log("Profile error: " . $e->getMessage());
    header("Location: homepage.php?error=profile_error");
    exit();
}

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $redirectUrl = "profile.php?id=" . $userId;
        
        // Admin actions
        if ($_SESSION['user']['role'] === 'admin') {
            if (isset($_POST['action'])) {
                switch ($_POST['action']) {
                    case 'remove_user':
                        if (isset($_POST['user_id']) && $controller->removeUser($_POST['user_id'])) {
                            header("Location: homepage.php?success=user_removed");
                            exit();
                        }
                        break;
                        
                    case 'remove_service':
                        if (isset($_POST['service_id']) && $controller->removeService($_POST['service_id'])) {
                            header("Location: $redirectUrl&success=service_removed");
                            exit();
                        }
                        break;
                        
                    case 'remove_genre':
                        if (isset($_POST['genre_id']) && $controller->removeGenre($_POST['genre_id'])) {
                            header("Location: $redirectUrl&success=genre_removed");
                            exit();
                        }
                        break;
                }
            } 
            elseif (isset($_POST['promote_to_admin'])) {
                if ($controller->promoteToAdmin($userId)) {
                    header("Location: $redirectUrl&success=user_promoted");
                    exit();
                }
            }
            elseif (isset($_POST['add_genre'])) {
                $newGenre = trim($_POST['new_genre']);
                if (!empty($newGenre) && $controller->addGenre($newGenre)) {
                    header("Location: $redirectUrl&success=genre_added");
                    exit();
                }
            }
        }
        
        // Non-admin actions
        if (isset($_POST['become_musician']) && $_SESSION['user']['role'] === 'client') {
            if ($controller->convertToMusician($currentUserId)) {
                $_SESSION['user']['role'] = 'musician';
                header("Location: edit_profile.php?success=became_musician");
                exit();
            }
        }
        
    } catch (Exception $e) {
        error_log("Profile action error: " . $e->getMessage());
        header("Location: $redirectUrl&error=action_failed");
        exit();
    }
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
                        <?php foreach ($genres as $genre): ?>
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
                    <?php if ($activeTab === 'purchased'): ?>
                        <p>Purchase Date: <?= htmlspecialchars($service['purchase_date']) ?></p>
                        <p>Status: 
                            <span style="color: <?= $service['purchase_status'] === 'completed' ? 'green' : 'orange' ?>">
                                <?= $service['purchase_status'] === 'completed' ? 'Completed' : 'Pending' ?>
                            </span>
                        </p>
                        <p>Event Date: <?= htmlspecialchars($service['event_date']) ?></p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p>No events found.</p>
        <?php endif; ?>
    </div>
</body>
</html>
