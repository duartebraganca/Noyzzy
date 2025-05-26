<?php
session_start();
$pdo = new PDO('sqlite:../database/database.db');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Fetch all genres for the dropdown
$stmt = $pdo->query("SELECT name FROM genres ORDER BY name ASC");
$genres = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Search query
$searchResults = [];
if ($_SERVER["REQUEST_METHOD"] == "GET") {
    $genre = $_GET['genre'] ?? '';
    $maxPrice = is_numeric($_GET['max_price']) ? (float)$_GET['max_price'] : null;
    $minDuration = is_numeric($_GET['min_duration']) ? (int)$_GET['min_duration'] : null;
    $minRating = is_numeric($_GET['min_rating']) ? (float)$_GET['min_rating'] : null;

    $query = "
        SELECT 
            s.id, 
            s.title, 
            s.description, 
            g.name AS genre, 
            s.price_per_hour, 
            s.min_duration_minutes,
            s.max_duration_minutes,
            s.media_path, 
            (SELECT AVG(r.rating) FROM reviews r WHERE r.service_id = s.id) AS avg_rating,            
            COALESCE((
                SELECT GROUP_CONCAT(u.name || ' (' || u.username || ')', ', ')
                FROM service_musicians sm
                JOIN users u ON sm.musician_id = u.id
                WHERE sm.service_id = s.id
            ), '—') AS musician_names,
            -- Subquery for musician ids
            (
                SELECT GROUP_CONCAT(u.id, ',')
                FROM service_musicians sm
                JOIN users u ON sm.musician_id = u.id
                WHERE sm.service_id = s.id
            ) AS musician_ids
        FROM services s
        LEFT JOIN genres g ON s.genre_id = g.id
        WHERE s.available = TRUE
    ";
    $params = [];

    if (!empty($genre)) {
        $query .= " AND s.genre_id = ?";
        $params[] = $genre;
    }
    if (!is_null($maxPrice)) {
        $query .= " AND s.price_per_hour <= ?";
        $params[] = $maxPrice;
    }
    if (!is_null($minDuration)) {
        $query .= " AND s.min_duration_minutes >= ?";
        $params[] = $minDuration;
    }
    if (!is_null($minRating)) {
        $query .= " AND s.average_rating >= ?";
        $params[] = $minRating;
    }

    $query .= " ORDER BY avg_rating DESC, s.created_at DESC";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $searchResults = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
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
    <!-- Header with logo and actions -->
    <header>
        <div class="logo">Noyzzy</div>
        <div class="header-right">
            <div class="actions">
                <a href="profile.php">Profile/Login</a>
                <?php if ($_SESSION['user']['role'] === 'musician'): ?>
                    <a href="list_service.php">List a New Service</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Main content area -->
        <div class="hero-section">
            <div class="hero-left-content">
                <div class="hero-left">
                    <h1>Search Results</h1>
                </div>
            </div>
        </div>
        <!-- Search Results Section -->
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
                        <p>Average Rating: <?= htmlspecialchars(number_format($service['avg_rating'], 1)) ?>/5</p>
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
                            <a href="payment_page.php?service_id=<?= htmlspecialchars($service['id']) ?>">
                                <button type="button">Simulate Payment</button>
                            </a>
                        <?php endif; ?>
                        <span class="payment-status" id="payment-status-<?= htmlspecialchars($service['id']) ?>"></span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="text-align:center;">No services match your search criteria.</p>
            <?php endif; ?>
        </div>
    </div>

    <div>
        <a href="homepage.php">
            <button type="button">Back to Home Page</button>
        </a>
    </div>

    <script src="payment.js"></script>
</body>
</html> 