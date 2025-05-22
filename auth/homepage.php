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
    <link rel="stylesheet" href="/styles/homepage.css">~
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500&display=swap" rel="stylesheet">
    
    <title>Client Homepage</title>
</head>
<body>
    <!-- Header with logo, user search, and actions -->
    <header>
        <div class="logo">Noyzzy</div>
        <form class="search-box" method="GET" action="" style="margin: 0 2rem; flex: 1;">
            <input type="text" name="username" placeholder="Search for a user" required>
            <button type="submit">Search</button>
        </form>
        <div class="actions">
            <a href="profile.php">Profile</a>
            <?php if ($_SESSION['user']['role'] === 'musician'): ?>
                <a href="list_service.php">List a New Service</a>
            <?php endif; ?>
        </div>
    </header>

    <div class="main-wrapper">
        <div class="hero-section">
            <div class="hero-left">
                <h1>Spin your sound,<br>book your vibe.</h1>
                <h3>Noyzyy connects you with talented performers at a moment's notice</h3>
            </div>
            <div class="hero-right">
                <img src="../uploads/band.png" alt="Rock On" style="max-width:600px; max-height:600px;">
            </div>
        </div>

        <section>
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

                    <form id="header-search-people" class="form-area" novalidate autocomplete="off">
                        <div class="row">
                            <div class="col-md-10">
                                <div class="styled-input wide multi">
                                    <!-- First Name -->
                                    <div class="first-name">
                                      <input type="text" name="fn" id="fn" required />
                                      <label>Genre</label>
                                      <svg class="icon--check"><use href="#check-icon"></use></svg>
                                      <svg class="icon--error"><use href="#error-icon"></use></svg>
                                    </div>

                                    <!-- Last Name -->
                                    <div class="last-name">
                                      <input type="text" name="ln" id="ln" required />
                                      <label>Max Price (€)</label>
                                      <svg class="icon--check"><use href="#check-icon"></use></svg>
                                      <svg class="icon--error"><use href="#error-icon"></use></svg>
                                    </div>

                                    <!-- City -->
                                    <div class="city">
                                      <input type="text" name="city" id="city" />
                                      <label>Minimal Duration</label>
                                      <svg class="icon--check"><use href="#check-icon"></use></svg>
                                      <svg class="icon--error"><use href="#error-icon"></use></svg>
                                    </div>

                                    <!-- State -->
                                    <div class="state">
                                      <select name="state">
                                        <option value="one">1</option>
                                        <option value="two">2</option>
                                        <option value="three">3</option>
                                        <option value="quatro">4</option>
                                        <option value="cinco">5</option>
                                    </select>
                                    <label>Minimal Rating</label>
                                    <svg class="chevron-down"><use href="#chevron-icon"></use></svg>
                                </div>
                            </div>
                        </div>
    
                        <div class="col-md-2 no-pad-left-10">
                            <button type="submit" class="primary-btn serach-btn">SEARCH</button>
                        </div>
                    </div>
                </form>
        </section>

        <!-- Success message -->
        <?php if (isset($_GET['success']) && $_GET['success'] === 'service_created'): ?>
            <p style="color: green; text-align:center;"><strong>Service successfully created!</strong></p>
        <?php endif; ?>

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
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="text-align:center;">No services available.</p>
            <?php endif; ?>
        </div>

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
                            <img src="<?= htmlspecialchars($service['media_path']) ?>" alt="Service Media" style="max-width: 200px; max-height: 200px;">
                        <?php endif; ?>
                        <?php
                        if ($isAuthor) {
                            echo '<a href="service_chat_inbox.php?service_id=' . htmlspecialchars($service['id']) . '"><button type="button">View Service Chats</button></a>';
                        }
                        ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="text-align:center;">No services match your search criteria.</p>
            <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <script src="username_search.js"></script>
    <script src="payment.js"></script>
</body>
</html>