<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$pdo = new PDO('sqlite:../database/database.db');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$userId = $_SESSION['user']['id'];

$stmt = $pdo->prepare("SELECT name, username, email, profile_picture FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo "User not found.";
    exit();
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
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

    //change password
    if (!empty($password)) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET name = ?, username = ?, email = ?, password_hash = ?, profile_picture = ? WHERE id = ?");
        $stmt->execute([$name, $username, $email, $password_hash, $profilePicture, $userId]);
    } else {
        $stmt = $pdo->prepare("UPDATE users SET name = ?, username = ?, email = ?, profile_picture = ? WHERE id = ?");
        $stmt->execute([$name, $username, $email, $profilePicture, $userId]);
    }

    $_SESSION['user']['name'] = $name;
    $_SESSION['user']['username'] = $username;
    $_SESSION['user']['email'] = $email;
    $_SESSION['user']['profile_picture'] = $profilePicture;

    header("Location: profile.php");
    exit();
}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile</title>
</head>
<body>
    <h1>Edit Profile</h1>
    <form method="POST" action="edit_profile.php" enctype="multipart/form-data">
        <label for="name">Name:</label>
        <input type="text" id="name" name="name" value="<?= htmlspecialchars($user['name']) ?>" required><br>

        <label for="username">Username:</label>
        <input type="text" id="username" name="username" value="<?= htmlspecialchars($user['username']) ?>" required><br>

        <label for="email">Email:</label>
        <input type="email" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required><br>

        <label for="password">New Password (leave blank to keep current password):</label>
        <input type="password" id="password" name="password"><br>

        <label for="profile_picture">Profile Picture:</label>
        <input type="file" id="profile_picture" name="profile_picture" accept="image/jpeg, image/png, image/gif"><br>
        
        <?php if (!empty($user['profile_picture'])): ?>
            <p>Current Profile Picture:</p>
            <img src="../uploads/profile_pictures/<?= htmlspecialchars($user['profile_picture']) ?>" alt="Profile Picture" width="100">
        <?php endif; ?>

        <button type="submit">Save Changes</button>
    </form>
</body>
</html>