<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (isset($_GET['username'])) {
    $username = sanitize_input($_GET['username']);
    
    // Get user ID from username
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if ($user) {
        // Redirect to profile with user ID
        header("Location: profile.php?id=" . $user['id']);
        exit();
    } else {
        // If user not found, redirect back with error
        header("Location: homepage.php?error=user_not_found");
        exit();
    }
} else {
    // If no username provided, redirect to homepage
    header("Location: homepage.php");
    exit();
}