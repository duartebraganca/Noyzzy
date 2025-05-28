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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($user['name']) ?>'s Profile</title>
    <link rel="stylesheet" href="../assets/css/profile.css">
</head>
<body>
    <?php require_once __DIR__ . '/../templates/layout/header.php'; ?>
    <div class="profile-layout">
        <!-- Left Profile Section -->
        <div class="profile-sidebar">
            <div class="profile-card">
                <img src="/uploads/profile_pictures/<?= htmlspecialchars($user['profile_picture']) ?>" 
                     onerror="this.onerror=null; this.src='<?= htmlspecialchars($user['profile_picture']) ?>'" 
                     alt="Profile Picture" class="profile-picture">
                
                <div class="profile-info">
                    <h2><?= htmlspecialchars($user['name']) ?></h2>
                    <p class="username">@<?= htmlspecialchars($user['username']) ?></p>
                    
                    <?php if ($_SESSION['user']['role'] === 'admin' && $user['role'] !== 'admin'): ?>
                        <form method="POST" action="" class="profile-action">
                            <button type="submit" name="promote_to_admin" class="btn btn-admin">Promote to Admin</button>
                        </form>
                    <?php endif; ?>

                    <?php if ($user['role'] === 'client' && $profileUserId === $_SESSION['user']['id']): ?>
                        <form method="POST" action="profile.php" class="profile-action">
                            <button type="submit" name="become_musician" class="btn btn-musician">Become a Musician</button>
                        </form>
                    <?php endif; ?>
                    
                    <div class="profile-details">
                        <p><span class="detail-label">Email:</span> <?= htmlspecialchars($user['email']) ?></p>
                        <p><span class="detail-label">Member since:</span> <?= date('F Y', strtotime($user['created_at'])) ?></p>
                        <p><span class="detail-label">Role:</span> <span class="role-badge"><?= htmlspecialchars($user['role']) ?></span></p>
                        
                        <?php if ($user['role'] === 'musician'): ?>
                            <p><span class="detail-label">Rating:</span> 
                                <?php if ($user['rating'] > 0): ?>
                                    <span class="rating"><?= number_format($user['rating'], 1) ?>/5.0</span>
                                <?php else: ?>
                                    <span class="rating">No ratings yet</span>
                                <?php endif; ?>
                            </p>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($musicianProfile): ?>
                        <div class="musician-details">
                            <h3>About</h3>
                            <p class="bio"><?= htmlspecialchars($musicianProfile['bio']) ?></p>
                            
                            <p><span class="detail-label">Location:</span> <?= htmlspecialchars($musicianProfile['location']) ?></p>
                            
                            <p><span class="detail-label">Genres:</span>
                                <?php
                                $genres = json_decode($musicianProfile['genres'], true);
                                echo $genres ? htmlspecialchars(implode(', ', $genres)) : '—';
                                ?>
                            </p>
                            
                            <p><span class="detail-label">Instruments:</span>
                                <?php
                                $instruments = json_decode($musicianProfile['instruments'], true);
                                echo $instruments ? htmlspecialchars(implode(', ', $instruments)) : '—';
                                ?>
                            </p>
                        </div>
                    <?php endif; ?>
                    
                    <div class="profile-actions">
                        <?php if ($_SESSION['user']['id'] != $user['id']): ?>
                            <a href="chat.php?user_id=<?= htmlspecialchars($user['id']) ?>" class="btn btn-chat">Send Message</a>
                        <?php endif; ?>
                        
                        <?php if ($userId == $_SESSION['user']['id']): ?>
                            <a href="edit_profile.php" class="btn btn-edit">Edit Profile</a>
                        <?php endif; ?>
                        
                        <a href="logout.php" class="btn btn-logout">Logout</a>
                    </div>
                </div>
            </div>
            
            <?php if ($_SESSION['user']['role'] === 'admin'): ?>
                <div class="admin-actions">
                    <!-- Admin action forms would go here -->
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Right Content Section -->
        <div class="profile-content">
            <!-- Tab Navigation -->
            <div class="tab-navigation">
                <?php if ($user['role'] === 'musician'): ?>
                    <a href="?id=<?= $profileUserId ?>&tab=ongoing" class="tab <?= $activeTab === 'ongoing' ? 'active' : '' ?>">
                        Active Services
                    </a>
                    <a href="?id=<?= $profileUserId ?>&tab=finished" class="tab <?= $activeTab === 'finished' ? 'active' : '' ?>">
                        Finished Services
                    </a>
                    <a href="?id=<?= $profileUserId ?>&tab=purchased" class="tab <?= $activeTab === 'purchased' ? 'active' : '' ?>">
                        Purchased Events
                    </a>
                <?php else: ?>
                    <a href="?id=<?= $profileUserId ?>&tab=purchased" class="tab active">
                        Purchased Events
                    </a>
                <?php endif; ?>
            </div>
            
            <!-- Services List -->
            <div class="services-grid">
                <?php if (!empty($services)): ?>
                    <?php foreach ($services as $service): ?>
                        <div class="service-card">
                            <h3>
                                <a href="service.php?id=<?= htmlspecialchars($service['id']) ?>">
                                    <?= htmlspecialchars($service['title']) ?>
                                </a>
                            </h3>
                            <p class="service-description"><?= htmlspecialchars($service['description']) ?></p>
                            <div class="service-meta">
                                <span class="genre"><?= htmlspecialchars($service['genre_name']) ?></span>
                                <span class="price">€<?= htmlspecialchars($service['price_per_hour']) ?>/hour</span>
                            </div>
                            
                            <?php if ($activeTab === 'purchased'): ?>
                                <div class="purchase-details">
                                    <p><span class="detail-label">Purchased:</span> <?= date('M j, Y', strtotime($service['purchase_date'])) ?></p>
                                    <p><span class="detail-label">Status:</span> 
                                        <span class="status-<?= $service['purchase_status'] ?>">
                                            <?= ucfirst($service['purchase_status']) ?>
                                        </span>
                                    </p>
                                    <p><span class="detail-label">Event Date:</span> <?= date('M j, Y', strtotime($service['event_date'])) ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-services">
                        <p>No services found</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php require_once __DIR__ . '/../templates/modals/list_service_modal.php'; ?>
    <script src="../assets/js/list_service_modal.js"></script>
</body>
</html>