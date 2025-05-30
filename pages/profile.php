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
            if ($controller->convertToMusician($loggedInUserId)) {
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
            <?php require_once __DIR__ . '/../templates/profile/profile_card.php'; ?>
            
            <?php if ($_SESSION['user']['role'] === 'admin'): ?>
                <div class="admin-actions">
                    
                    <form method="post" action="">
                        <input type="hidden" name="user_id" value="<?= htmlspecialchars($user['id']) ?>">
                        <button type="submit" name="action" value="remove_user" onclick="return confirm('Are you sure you want to remove this user?');">
                            Remove User
                        </button>
                    </form>

                    <?php if ($user['role'] !== 'admin'): ?>
                    <form method="post" action="">
                        <button type="submit" name="promote_to_admin" onclick="return confirm('Promote this user to admin?');">
                            Promote to Admin
                        </button>
                    </form>
                    <?php endif; ?>

                    <!-- Add Genre -->
                    <form method="post" action="">
                        <input type="text" name="new_genre" placeholder="New Genre" required>
                        <button type="submit" name="add_genre">Add Genre</button>
                    </form>

                    <!-- Remove Genre -->
                    <form method="post" action="">
                        <select name="genre_id" required>
                            <option value="">Select Genre to Remove</option>
                            <?php foreach ($genres as $genre): ?>
                                <option value="<?= htmlspecialchars($genre['id']) ?>"><?= htmlspecialchars($genre['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" name="action" value="remove_genre">Remove Genre</button>
                    </form>
                </div>
            <?php endif; ?>

            <!-- Become Musician Button -->
            <?php if ($loggedInUserId == $user['id'] && $_SESSION['user']['role'] === 'client'): ?>
                <form method="post" action="">
                    <button type="submit" name="become_musician">Become Musician</button>
                </form>
            <?php endif; ?>
        </div>
        
        <!-- Right Content Section -->
        <div class="profile-content">
            <!-- Tab Navigation -->
            <?php $profileUserId = $user['id']; ?>
            <?php include __DIR__ . '/../templates/profile/tab.php'; ?>
            
            <!-- Services List -->
            <div class="services-grid">
                <?php if (!empty($services)): ?>
                    <?php foreach ($services as $service): ?>
                        <?php include __DIR__ . '/../templates/ultimate_service_card.php'; ?>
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