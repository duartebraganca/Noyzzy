<?php

require_once __DIR__ . '/../classes/Service.php';
require_once __DIR__ . '/../classes/Genre.php';

session_start(); // Start the session to access user data

$serviceModel = new Service(); //_construct() initializes the PDO connection
$allServices = $serviceModel->getAllServices(); // Fetch all services with their details, genre, average rating, and associated musicians

$genreModel = new Genre(); // _construct() initializes the PDO connection
$genres = $genreModel->getAllGenres(); // Fetch all genres from the database

$searchResults = [];

if ($_SERVER["REQUEST_METHOD"] == "GET" && isset($_GET['search'])) {
    header("Location: search_results.php?" . http_build_query($_GET));
    exit();
}

// Handle user search
if (isset($_GET['username'])) {
    $searchedUsername = $_GET['username'];

    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$searchedUsername]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        header("Location: profile.php?id=" . $user['id']);
        exit();
    } else {
        echo "User not found. Please try again.";
    }
}

$viewData = [
    'genres' => $genres,
    'allServices' => $allServices,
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
    <link rel="stylesheet" href="../styles/list_service_modal.css?v=1.1">
    <title>Client Homepage</title>
    <link rel="stylesheet" href="../styles/payment_modal.css">
</head>
<body>
    <!-- Header with logo, user search, and actions -->
    <?php require_once __DIR__ . '/../templates/header.php'; ?>

    <!-- Main content area -->
    <div class="main-wrapper">
        <!-- Hero Section - "Spin your vibe,..."; Band picture; Search Bar  -->
        <!-- Hero Section calls search_form.php for the  -->
        <?php require_once __DIR__ . '/../templates/homepage/hero_section.php';?> 

        <!-- All Services Section -->
        <h2 style="text-align:center;">All Services</h2>
        <div class="services-container">
            <?php if (!empty($allServices)): ?>
                <?php foreach ($allServices as $service): ?>
                    <div class="service-card">
                        <h3>
                            <a href="service.php?id=<?= htmlspecialchars($service['id']) ?>">
                                <?= htmlspecialchars($service['title']) ?>
                            </a>
                        </h3>
                        <?php
                        $names = explode(', ', $service['musician_names']);
                        $ids = explode(',', $service['musician_ids']);
                        $musicians = [];
                        for ($i = 0; $i < count($names); $i++) {
                            if (isset($ids[$i]) && trim($names[$i]) !== '—') {
                                if ($_SESSION['user']['id'] != $ids[$i]) {
                                    $musicians[] = '<a href="profile.php?id=' . htmlspecialchars($ids[$i]) . '">' . htmlspecialchars($names[$i]) . '</a>'
                                        . ' <a href="chat.php?user_id=' . htmlspecialchars($ids[$i]) . '&service_id=' . htmlspecialchars($service['id']) . '"><button type="button">Chat</button></a>';
                                } else {
                                    $musicians[] = '<a href="profile.php?id=' . htmlspecialchars($ids[$i]) . '">' . htmlspecialchars($names[$i]) . '</a>';
                                }
                            }
                        }
                        ?>
                        <p><strong>Musicians:</strong> <?= $musicians ? implode(', ', $musicians) : '—' ?></p>
                        <p><?= htmlspecialchars($service['description']) ?></p>
                        <p>Genre: <?= htmlspecialchars($service['genre']) ?></p>
                        <?php
                            $customOffer = null;
                            $isAuthor = in_array($_SESSION['user']['id'], $ids);
                            if ($isAuthor || $_SESSION['user']['id'] != $ids[0]) {
                                $stmt = $pdo->prepare("SELECT offer_amount FROM custom_offers WHERE service_id = ? AND (recipient_id = ? OR sender_id = ?) AND status = 'accepted' ORDER BY created_at DESC LIMIT 1");
                                $stmt->execute([$service['id'], $_SESSION['user']['id'], $_SESSION['user']['id']]);
                                $customOffer = $stmt->fetchColumn();
                            }
                        ?>
                        <p>Price per Hour: €<?= htmlspecialchars($customOffer !== false && $customOffer !== null ? $customOffer : $service['price_per_hour']) ?></p>
                        <p>
                          Average Rating: 
                          <?php if ($service['avg_rating'] === null): ?>
                              No Reviews
                          <?php else: ?>
                              <?= htmlspecialchars(number_format($service['avg_rating'], 1)) ?>/5
                          <?php endif; ?>
                        </p>
                        <p>Min Duration: <?= htmlspecialchars($service['min_duration_minutes']) ?> min</p>
                        <p>Max Duration: <?= htmlspecialchars($service['max_duration_minutes']) ?> min</p>
                        <?php if (!empty($service['media_path'])): ?>
                            <img src="../<?= htmlspecialchars($service['media_path']) ?>" alt="Service Media" style="max-width: 200px; max-height: 200px;">
                        <?php endif; ?>
                        <?php
                        if ($isAuthor) {
                            echo '<a href="service_chat_inbox.php?service_id=' . htmlspecialchars($service['id']) . '"><button type="button">View Service Chats</button></a>';
                        }
                        ?>
                        <?php if (!$isAuthor): ?>
                            <button type="button" class="simulate-payment-btn" 
                                    data-service-id="<?= htmlspecialchars($service['id']) ?>"
                                    data-price-per-hour="<?= htmlspecialchars($customOffer !== false && $customOffer !== null ? $customOffer : $service['price_per_hour']) ?>"
                                    data-min-duration="<?= htmlspecialchars($service['min_duration_minutes']) ?>"
                                    data-max-duration="<?= htmlspecialchars($service['max_duration_minutes']) ?>">
                                Simulate Payment
                            </button>
                        <?php endif; ?>
                        <span class="payment-status" id="payment-status-<?= htmlspecialchars($service['id']) ?>"></span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="text-align:center;">No services available.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Payment Modal -->
    <?php require_once __DIR__ . '/../templates/modals/payment_modal.php'; ?>

    <!-- Search Results Section -->
    <?php if ($_SERVER["REQUEST_METHOD"] == "GET" && isset($_GET['search'])): ?>
        <h2 style="text-align:center;">Search Results</h2>
        <div class="services-container">
            <?php if (!empty($searchResults)): ?>

                <?php foreach ($searchResults as $service): ?>
                    <div class="service-card">
                        <h3>
                            <a href="service.php?id=<?= htmlspecialchars($service['id']) ?>">
                                <?= htmlspecialchars($service['title']) ?>
                            </a>
                        </h3>
                        <?php
                        $names = explode(', ', $service['musician_names']);
                        $ids = explode(',', $service['musician_ids']);
                        $musicians = [];
                        for ($i = 0; $i < count($names); $i++) {
                            if (isset($ids[$i]) && trim($names[$i]) !== '—') {
                                if ($_SESSION['user']['id'] != $ids[$i]) {
                                    $musicians[] = '<a href="profile.php?id=' . htmlspecialchars($ids[$i]) . '">' . htmlspecialchars($names[$i]) . '</a>'
                                        . ' <a href="chat.php?user_id=' . htmlspecialchars($ids[$i]) . '&service_id=' . htmlspecialchars($service['id']) . '"><button type="button">Chat</button></a>';
                                } else {
                                    $musicians[] = '<a href="profile.php?id=' . htmlspecialchars($ids[$i]) . '">' . htmlspecialchars($names[$i]) . '</a>';
                                }
                            }
                        }
                        ?>
                        <p><strong>Musicians:</strong> <?= $musicians ? implode(', ', $musicians) : '—' ?></p>
                        <p><?= htmlspecialchars($service['description']) ?></p>
                        <p>Genre: <?= htmlspecialchars($service['genre']) ?></p>
                        <p>Price per Hour: €<?= htmlspecialchars($service['price_per_hour']) ?></p>

                        <p>
                            Average Rating: 
                            <?php if ($service['avg_rating'] === null): ?>
                                No Reviews
                            <?php else: ?>
                                <?= htmlspecialchars(number_format($service['avg_rating'], 1)) ?>/5
                            <?php endif; ?>
                        </p>

                        <p>Min Duration: <?= htmlspecialchars($service['min_duration_minutes']) ?> min</p>
                        <p>Max Duration: <?= htmlspecialchars($service['max_duration_minutes']) ?> min</p>
                        <?php if (!empty($service['media_path'])): ?>
                            <img src="../<?= htmlspecialchars($service['media_path']) ?>" alt="Service Media" style="max-width: 200px; max-height: 200px;">
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- List Service Modal -->
    <?php require_once __DIR__ . '/../templates/modals/list_service_modal.php';?>

    <script src="../java/username_search.js"></script>
    <script src="../java/payment.js"></script>
    <script src="../java/payment_modal.js"></script>
    <script src="../java/list_service_modal.js"></script>
</body>
</html>