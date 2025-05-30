<?php

require_once __DIR__ . '/../classes/Service.php';
require_once __DIR__ . '/../classes/Genre.php';
require_once __DIR__ . '/../classes/User.php';

session_start();

// Track if user is logged in
$isLoggedIn = isset($_SESSION['user']);

// Set up models
$serviceModel = new Service();
$genreModel = new Genre();
$genres = $genreModel->getAllGenres();

// Determine if we're searching or showing all services
$isSearchMode = isset($_GET['search']);
$pageTitle = $isSearchMode ? "Search Results" : "All Services";

// Get appropriate services based on mode
if ($isSearchMode) {
    // Process search parameters
    $searchParams = [
        'genre' => $_GET['genre'] ?? null,
        'max_price' => !empty($_GET['max_price']) ? $_GET['max_price'] : null,
        'min_duration' => !empty($_GET['min_duration']) ? $_GET['min_duration'] : null,
        'min_rating' => !empty($_GET['min_rating']) ? $_GET['min_rating'] : null,
    ];
    $services = $serviceModel->searchServices($searchParams);
} else {
    $services = $serviceModel->getAllServices();
}

// Handle user search from header
if (isset($_GET['username']) && !empty($_GET['username'])) {
    $searchedUsername = trim(htmlspecialchars($_GET['username']));
    $userModel = new User(); // Create a User class if it doesn't exist
    $user = $userModel->getUserByUsername($searchedUsername);
    
    if ($user) {
        header("Location: profile.php?id=" . $user['id']);
        exit();
    } else {
        $searchError = "User not found: " . $searchedUsername;
    }
}

// Prepare view data
$viewData = [
    'genres' => $genres,
    'services' => $services,
    'isSearchMode' => $isSearchMode,
    'searchParams' => $searchParams ?? null,
    'currentUser' => $_SESSION['user'] ?? null,
    'isLoggedIn' => $isLoggedIn,
    'searchError' => $searchError ?? null
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/css/homepage.css">
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500&display=swap" rel="stylesheet">
    <script src="../assets/js/payment_modal.js" defer></script>
    <title><?= $pageTitle ?> - Noyzyy</title>
</head>
<body>
    <!-- Header with logo, user search, and actions -->
    <?php require_once __DIR__ . '/../templates/layout/header.php'; ?>

    <div class="main-wrapper">
        <?php if (!$isSearchMode): ?>
            <!-- Only show hero section on main homepage view -->
            <?php require_once __DIR__ . '/../templates/homepage/hero_section.php'; ?>
        <?php else: ?>
            <!-- For search results, show search form for refinement -->
            <div class="search-container">
                <?php require_once __DIR__ . '/../templates/homepage/search_form.php'; ?>
                
                <!-- Back button -->
                <div style="text-align:center; margin: 10px 0;">
                    <a href="homepage.php">
                        <button type="button">Back to All Services</button>
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <!-- Services Section (either all services or search results) -->
        <h2 style="text-align:center;"><?= $pageTitle ?></h2>
        <div class="services-container">
            <?php if (!empty($viewData['services'])): ?>
                <?php foreach ($viewData['services'] as $service): ?>
                    <?php 
                    // Skip services where current user is an author
                    if (isset($_SESSION['user']) && isset($service['musician_ids'])) {
                        $musicianIds = explode(',', $service['musician_ids']);
                        if (in_array($_SESSION['user']['id'], $musicianIds)) {
                            continue; // Skip to next service
                        }
                    }
                    ?>
                    <?php require __DIR__ . '/../templates/ultimate_service_card.php'; ?>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="text-align:center;">
                    <?= $isSearchMode ? 'No services match your search criteria.' : 'No services available.' ?>
                </p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modals -->
    <?php require_once __DIR__ . '/../templates/modals/payment_modal.php'; ?>
    <?php require_once __DIR__ . '/../templates/modals/list_service_modal.php'; ?>

    <!-- Scripts -->
    <script src="../assets/js/username_search.js"></script>
    <script src="../assets/js/payment.js"></script>
    <script src="../assets/js/payment_modal.js"></script>
    <script src="../assets/js/list_service_modal.js"></script>
</body>
</html>