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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile</title>
    <link rel="stylesheet" href="../styles/profile.css">
</head>
<body>
    <h1>Profile</h1>
    <div class="profile-container">
    <!-- Profile Picture -->
        <img src="/uploads/profile_pictures/<?= htmlspecialchars($profilePicture) ?>" 
             onerror="this.onerror=null; this.src='<?= htmlspecialchars($profilePicture) ?>'" 
             alt="Profile Picture" 
             class="profile-picture"
             width="100" height="100">
    <!-- Admin Button -->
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
    <!-- Logout Button -->
    <div>
        <a href="logout.php">
            <button type="button">Logout</button>
        </a>
    </div>
    <!-- Edit Profile Button -->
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
</body>
</html>