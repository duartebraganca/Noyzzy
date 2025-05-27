<?php
require_once __DIR__ . '/../classes/Service.php';
require_once __DIR__ . '/../classes/Genre.php';

session_start();

$isLoggedin = isset($_SESSION['user']);

$serviceModel = new Service();
$genreModel = new Genre();
$genres = $genreModel->getAllGenres();

// Process search parameters
$searchParams = [
    'genre' => $_GET['genre'] ?? null,
    'max_price' => !empty($_GET['max_price']) ? $_GET['max_price'] : null,
    'min_duration' => !empty($_GET['min_duration']) ? $_GET['min_duration'] : null,
    'min_rating' => !empty($_GET['min_rating']) ? $_GET['min_rating'] : null,
];

$searchResults = $serviceModel->searchServices($searchParams);

$viewData = [
    'genres' => $genres,
    'services' => $searchResults,
    'currentUser' => $_SESSION['user'] ?? null
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/styles/homepage.css">
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500&display=swap" rel="stylesheet">
    <title>Search Results</title>
</head>
<body>
    <?php require_once __DIR__ . '/../templates/header.php'; ?>

    <div class="main-wrapper">
        <?php require_once __DIR__ . '/../templates/homepage/search_form.php'; ?>
        
        <h2 style="text-align:center;">Search Results</h2>
        <div class="services-container">
            <?php if (!empty($viewData['services'])): ?>
                <?php foreach ($viewData['services'] as $service): ?>
                    <?php require __DIR__ . '/../templates/homepage/service_card.php'; ?>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="text-align:center;">No services match your search criteria.</p>
            <?php endif; ?>
        </div>
        
        <div style="text-align:center; margin-top: 20px;">
            <a href="homepage.php">
                <button type="button">Back to Home</button>
            </a>
        </div>
    </div>

    <script src="../java/username_search.js"></script>
</body>
</html>