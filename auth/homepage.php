<?php
session_start();
$pdo = new PDO('sqlite:../database/database.db');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Main query: fetch all services and associated musicians
$stmt = $pdo->query("
    SELECT 
        s.id, 
        s.title, 
        s.description, 
        g.name AS genre, 
        s.price_per_hour, 
        s.min_duration_minutes,
        s.max_duration_minutes,
        s.media_path, 
        AVG(r.rating) AS avg_rating,
        COALESCE(GROUP_CONCAT(u.name || ' (' || u.username || ')', ', '), '—') AS musician_names,
        GROUP_CONCAT(u.id) AS musician_ids
    FROM services s
    LEFT JOIN service_musicians sm ON s.id = sm.service_id
    LEFT JOIN users u ON sm.musician_id = u.id
    LEFT JOIN reviews r ON s.id = r.service_id
    LEFT JOIN genres g ON s.genre_id = g.id
    GROUP BY s.id
    ORDER BY s.created_at DESC
");
$allServices = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Filter query
$searchResults = [];
if ($_SERVER["REQUEST_METHOD"] == "GET" && isset($_GET['search'])) {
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
            AVG(r.rating) AS avg_rating,
            COALESCE(GROUP_CONCAT(u.name || ' (' || u.username || ')', ', '), '—') AS musician_names,
            GROUP_CONCAT(u.id) AS musician_ids
        FROM services s
        LEFT JOIN service_musicians sm ON s.id = sm.service_id
        LEFT JOIN users u ON sm.musician_id = u.id
        LEFT JOIN reviews r ON s.id = r.service_id
        LEFT JOIN genres g ON s.genre_id = g.id
        WHERE 1=1
    ";
    $params = [];

    if (!empty($genre)) {
        $query .= " AND g.name = ?";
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
        $query .= " AND r.rating >= ?";
        $params[] = $minRating;
    }

    $query .= " GROUP BY s.id ORDER BY avg_rating DESC, s.created_at DESC";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $searchResults = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Homepage</title>
</head>
<body>
    <h1>Welcome to Noyzzy</h1>

    <!-- Sucess message -->
    <?php if (isset($_GET['success']) && $_GET['success'] === 'service_created'): ?>
        <p style="color: green;"><strong>Service successfully created!</strong></p>
    <?php endif; ?>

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

    <!-- Profile Button -->
    <div>
        <a href="profile.php">
            <button type="button">Profile</button>
        </a>
    </div>   

    <!-- Search User -->
    <h2>Search for a User</h2>
    <div style="position:relative;">
        <input type="text" id="username_search" placeholder="Enter username" autocomplete="off" required>
        <div id="username_suggestions" style="border:1px solid #ccc; display:none; position:absolute; background:white; z-index:10;"></div>
        <button type="button" id="go_to_profile">Search</button>
    </div>

    <!-- List Service Button -->
    <?php if ($_SESSION['user']['role'] === 'musician'): ?>
        <div>
            <a href="list_service.php">
                <button type="button">List a New Service</button>
            </a>
        </div>
    <?php endif; ?>

    <!-- All Services Section -->
    <h2>All Services</h2>
    <?php if (!empty($allServices)): ?>
        <ul>
            <?php foreach ($allServices as $service): ?>
                <li>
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
                            // Only show chat button if the musician is NOT the logged-in user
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
                    // Check for a custom offer for this user                        
                        $customOffer = null;
                        $isAuthor = in_array($_SESSION['user']['id'], $ids);
                        if ($isAuthor || $_SESSION['user']['id'] != $ids[0]) { // user is author or not the first musician which is basically the author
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
                        <img src="<?= htmlspecialchars($service['media_path']) ?>" alt="Service Media" style="max-width: 200px; max-height: 200px;">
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
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p>No services available.</p>
    <?php endif; ?>

    <!-- Search Results Section (will probably implement a function for this) -->
    <?php if ($_SERVER["REQUEST_METHOD"] == "GET" && isset($_GET['search'])): ?>
        <h2>Search Results</h2>
        <?php if (!empty($searchResults)): ?>
            <ul>
                <?php foreach ($searchResults as $service): ?>
                    <li>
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
                                // Only show chat button if the musician is NOT the logged-in user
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
                        // Check for a custom offer for this user
                            $customOffer = null;
                            $isAuthor = in_array($_SESSION['user']['id'], $ids);
                            if ($isAuthor || $_SESSION['user']['id'] != $ids[0]) { // user is author or not the first musician which is basically the author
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
                            <img src="<?= htmlspecialchars($service['media_path']) ?>" alt="Service Media" style="max-width: 200px; max-height: 200px;">
                        <?php endif; ?>
                        <?php
                        if ($isAuthor) {
                            echo '<a href="service_chat_inbox.php?service_id=' . htmlspecialchars($service['id']) . '"><button type="button">View Service Chats</button></a>';
                        }
                        ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p>No services match your search criteria.</p>
        <?php endif; ?>
    <?php endif; ?>
    <script src="username_search.js"></script>
    <script src="payment.js"></script>
</body>
</html>

