<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$pdo = new PDO('sqlite:../database/database.db');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$userId = $_SESSION['user']['id'];

$stmt = $pdo->prepare("SELECT name, username, email, profile_picture, role FROM users WHERE id = ?");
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

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        $pdo->beginTransaction();

        $name = $_POST['name'] ?? $user['name'];
        $username = $_POST['username'] ?? $user['username'];
        $email = $_POST['email'] ?? $user['email'];
        $password = $_POST['password'] ?? '';
        $profilePicture = $user['profile_picture']; 

        // change profile picture 
        if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../uploads/profile_pictures/';
            
            $fileName = preg_replace("/[^a-zA-Z0-9\.\-_]/", "", $_FILES['profile_picture']['name']);
            $destPath = $uploadDir . $fileName;
            
            if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $destPath)) {
                $profilePicture = $fileName;
            }
            if (!empty($user['profile_picture']) && $user['profile_picture'] !== 'default.jpg') {
                $oldFilePath = $uploadDir . $user['profile_picture'];
                if (file_exists($oldFilePath)) {
                    unlink($oldFilePath);
                }
            }
        }

        //change password
        if (!empty($password)) {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET name = ?, username = ?, email = ?, password_hash = ?, profile_picture = ? WHERE id = ?");
            $stmt->execute([$name, $username, $email, $password_hash, $profilePicture, $userId]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET name = ?, username = ?, email = ?, profile_picture = ? WHERE id = ?");
            $stmt->execute([$name, $username, $email, $profilePicture, $userId]);
        }

        // Update musician profile if user is a musician
        if ($user['role'] === 'musician') {
            $bio = $_POST['bio'] ?? '';
            $location = $_POST['location'] ?? '';
            $genres = isset($_POST['genres']) ? json_encode($_POST['genres']) : '[]';
            
            // Handle instruments as array
            $instruments = [];
            if (isset($_POST['instruments']) && !empty($_POST['instruments'])) {
                $instruments = array_map('trim', explode(',', $_POST['instruments']));
            }
            $instruments = json_encode($instruments);

            if ($musicianProfile) {
                $stmt = $pdo->prepare("UPDATE musician_profiles SET bio = ?, location = ?, genres = ?, instruments = ? WHERE user_id = ?");
                $stmt->execute([$bio, $location, $genres, $instruments, $userId]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO musician_profiles (user_id, bio, location, genres, instruments) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$userId, $bio, $location, $genres, $instruments]);
            }
        }

        $pdo->commit();

        $_SESSION['user']['name'] = $name;
        $_SESSION['user']['username'] = $username;
        $_SESSION['user']['email'] = $email;
        $_SESSION['user']['profile_picture'] = $profilePicture;

        header("Location: profile.php");
        exit();
    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<p>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
}

// Fetch all available genres
$stmt = $pdo->query("SELECT id, name FROM genres ORDER BY name ASC");
$allGenres = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get current musician genres and instruments
$currentGenres = [];
$currentInstruments = [];
if ($musicianProfile) {
    $currentGenres = json_decode($musicianProfile['genres'], true) ?? [];
    $currentInstruments = json_decode($musicianProfile['instruments'], true) ?? [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/css/edit_profile.css">
    <title>Edit Profile</title>
</head>
<body>
    <?php require_once __DIR__ . '/../templates/layout/header.php'; ?>
    <main>
        <form class="service-form" method="POST" action="edit_profile.php" enctype="multipart/form-data">
            <div class="form-header">
                <h1>Edit Your Profile</h1>
                <p>Update your personal information and details</p>
            </div>
                <div class="form-section">
                    <h2>Basic Information</h2>

                    <div class="form-group">
                        <label for="name">Name:</label>
                        <input type="text" id="name" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="username">Username:</label>
                        <input type="text" id="username" name="username" value="<?= htmlspecialchars($user['username']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="email">Email:</label>
                        <input type="email" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="password">New Password (leave blank to keep current password):</label>
                        <input type="password" id="password" name="password">
                    </div>

                    <div class="form-group">
                        <label for="profile_picture">Profile Picture:</label>
                        <input type="file" id="profile_picture" name="profile_picture" accept="image/jpeg, image/png, image/gif">
                        <?php if (!empty($user['profile_picture'])): ?>
                            <p>Current Profile Picture:</p>
                            <img src="../uploads/profile_pictures/<?= htmlspecialchars($user['profile_picture']) ?>" alt="Profile Picture" width="100">
                        <?php endif; ?>
                </div>
            </div>

            <?php if ($user['role'] === 'musician'): ?>
                <div class="form-section">
                    <h2>Musician Profile</h2>
                    <div class="form-group">
                        <label for="bio">Bio:</label>
                        <textarea id="bio" name="bio"><?= htmlspecialchars($musicianProfile['bio'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="location">Location:</label>
                        <input type="text" id="location" name="location" value="<?= htmlspecialchars($musicianProfile['location'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label>Genres:</label>
                        <div class="checkbox-group">
                            <?php foreach ($allGenres as $genre): ?>
                                <div class="checkbox-item">
                                    <input type="checkbox" id="genre_<?= $genre['id'] ?>" name="genres[]" 
                                           value="<?= htmlspecialchars($genre['name']) ?>"
                                           <?= in_array($genre['name'], $currentGenres) ? 'checked' : '' ?>>
                                    <label for="genre_<?= $genre['id'] ?>"><?= htmlspecialchars($genre['name']) ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="instruments">Instruments (comma-separated):</label>
                        <input type="text" id="instruments" name="instruments" 
                               value="<?= htmlspecialchars(is_array($currentInstruments) ? implode(', ', $currentInstruments) : '') ?>"
                               placeholder="e.g., Guitar, Piano, Drums">
                    </div>
                </div>
                <div class="button-group">
                    <button type="submit" class="save-btn">Save Changes</button>
                    <a href="profile.php" class="cancel-btn">Cancel</a>
                </div>
        <?php endif; ?>
</form>
</main>
</body>
</html>