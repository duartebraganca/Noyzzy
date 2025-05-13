<?php
include 'includes/db.php';
include 'includes/functions.php';

$filters = [
    'genre' => $_GET['genre'] ?? null,
    'min_price' => $_GET['min_price'] ?? null,
    'max_price' => $_GET['max_price'] ?? null,
    'max_duration' => $_GET['max_duration'] ?? null,
    'min_rating' => $_GET['min_rating'] ?? null,
];

$services = getFilteredServices($pdo, $filters);
include 'includes/header.php';
?>

<h2>Explore Concerts</h2>
<form method="GET" action="home.php">
    <input type="text" name="genre" placeholder="Genre">
    <input type="number" name="min_price" placeholder="Min price">
    <input type="number" name="max_price" placeholder="Max price">
    <input type="number" name="max_duration" placeholder="Max duration (min)">
    <input type="number" step="0.1" name="min_rating" placeholder="Min rating (1-5)">
    <button type="submit">Search</button>
</form>

<div class="services-grid">
    <?php foreach ($services as $service): ?>
        <div class="service-card">
            <h3><?= htmlspecialchars($service['title']) ?></h3>
            <p><?= htmlspecialchars($service['description']) ?></p>
            <p>Genre: <?= htmlspecialchars($service['genre']) ?></p>
            <p>Duration: <?= $service['min_duration_minutes'] ?>–<?= $service['max_duration_minutes'] ?> min</p>
            <p>Price: €<?= $service['price_per_hour'] ?>/hr</p>
            <p>Rating: <?= $service['avg_rating'] ?? 'No ratings yet' ?></p>
        </div>
    <?php endforeach; ?>
</div>

<?php include 'includes/footer.php'; ?>
