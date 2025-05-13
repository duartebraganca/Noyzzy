<?php
session_start();
$pdo = new PDO('sqlite:../database/database.db');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Fetch trending services (e.g., based on reviews or bookings)
$stmt = $pdo->query("
    SELECT s.id, s.title, s.description, s.genre, s.price_per_hour, AVG(r.rating) AS avg_rating
    FROM services s
    LEFT JOIN reviews r ON s.id = r.service_id
    GROUP BY s.id
    ORDER BY avg_rating DESC, s.created_at DESC
    LIMIT 5
");
$trendingServices = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle search/filter form submission
$searchResults = [];
if ($_SERVER["REQUEST_METHOD"] == "GET" && isset($_GET['search'])) {
    $genre = $_GET['genre'] ?? '';
    $maxPrice = $_GET['max_price'] ?? '';
    $minDuration = $_GET['min_duration'] ?? '';
    $minRating = $_GET['min_rating'] ?? '';

    $query = "
        SELECT s.id, s.title, s.description, s.genre, s.price_per_hour, AVG(r.rating) AS avg_rating
        FROM services s
        LEFT JOIN reviews r ON s.id = r.service_id
        WHERE 1=1
    ";
    $params = [];

    if (!empty($genre)) {
        $query .= " AND s.genre = ?";
        $params[] = $genre;
    }
    if (!empty($maxPrice)) {
        $query .= " AND s.price_per_hour <= ?";
        $params[] = $maxPrice;
    }
    if (!empty($minDuration)) {
        $query .= " AND s.min_duration_minutes >= ?";
        $params[] = $minDuration;
    }
    if (!empty($minRating)) {
        $query .= " AND AVG(r.rating) >= ?";
        $params[] = $minRating;
    }

    $query .= " GROUP BY s.id ORDER BY avg_rating DESC, s.created_at DESC";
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
    <title>Client Homepage</title>
</head>
<body>
    <h1>Welcome to Music Booker</h1>

    <!-- Search Bar -->
    <form method="GET" action="">
        <h2>Search Services</h2>
        <label for="genre">Genre:</label>
        <input type="text" id="genre" name="genre" placeholder="e.g., Pop"><br>

        <label for="max_price">Max Price (€):</label>
        <input type="number" id="max_price" name="max_price" step="0.01"><br>

        <label for="min_duration">Min Duration (minutes):</label>
        <input type="number" id="min_duration" name="min_duration"><br>

        <label for="min_rating">Min Rating (1-5):</label>
        <input type="number" id="min_rating" name="min_rating" min="1" max="5"><br>

        <button type="submit" name="search">Search</button>
    </form>

    <!-- Trending Services -->
    <h2>Trending Services</h2>
    <?php if (!empty($trendingServices)): ?>
        <ul>
            <?php foreach ($trendingServices as $service): ?>
                <li>
                    <h3><?= htmlspecialchars($service['title']) ?></h3>
                    <p><?= htmlspecialchars($service['description']) ?></p>
                    <p>Genre: <?= htmlspecialchars($service['genre']) ?></p>
                    <p>Price per Hour: €<?= htmlspecialchars($service['price_per_hour']) ?></p>
                    <p>Average Rating: <?= htmlspecialchars(number_format($service['avg_rating'], 1)) ?>/5</p>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p>No trending services available.</p>
    <?php endif; ?>

    <!-- Search Results -->
    <?php if ($_SERVER["REQUEST_METHOD"] == "GET" && isset($_GET['search'])): ?>
        <h2>Search Results</h2>
        <?php if (!empty($searchResults)): ?>
            <ul>
                <?php foreach ($searchResults as $service): ?>
                    <li>
                        <h3><?= htmlspecialchars($service['title']) ?></h3>
                        <p><?= htmlspecialchars($service['description']) ?></p>
                        <p>Genre: <?= htmlspecialchars($service['genre']) ?></p>
                        <p>Price per Hour: €<?= htmlspecialchars($service['price_per_hour']) ?></p>
                        <p>Average Rating: <?= htmlspecialchars(number_format($service['avg_rating'], 1)) ?>/5</p>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p>No services match your search criteria.</p>
        <?php endif; ?>
    <?php endif; ?>
</body>
</html>

