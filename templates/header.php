<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Default CSS files that should be included on all pages
$default_css = [
    'css/homepage.css'
];

// Merge default CSS with page-specific CSS
$page_css = array_merge($default_css, $page_css ?? []);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SITE_NAME ?></title>
    
    <!-- Base CSS -->
    <link rel="stylesheet" href="../css/main.css">
    
    <!-- Page specific CSS -->
    <?php if (isset($page_css)): ?>
        <?php foreach ($page_css as $css): ?>
            <link rel="stylesheet" href="../<?= $css ?>">
        <?php endforeach; ?>
    <?php endif; ?>
    
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500&display=swap" rel="stylesheet">
</head>
<body>
    <header>
        <div class="logo"><?= SITE_NAME ?></div>
        <div class="header-right">
            <?php if (is_authenticated()): ?>
                <form class="search-box" method="GET" action="search_usernames.php">
                    <input type="text" name="username" placeholder="Search for a user" required>
                    <button type="submit">Search</button>
                </form>
                <div class="actions">
                    <a href="profile.php">Profile</a>
                    <a href="logout.php">Logout</a>
                </div>
            <?php endif; ?>
        </div>
    </header>
    <main> 