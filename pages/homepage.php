<?php

session_start();

$pdo = new PDO('sqlite:../database/database.db');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Fetch all genres
$stmt = $pdo->query("SELECT id, name FROM genres ORDER BY name ASC");
$genres = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
        (SELECT AVG(r.rating) FROM reviews r WHERE r.service_id = s.id) AS avg_rating,
        -- Subquery for musician names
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
    ORDER BY s.created_at DESC
");
$allServices = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Filter query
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
    <header>
        <div class="logo">Noyzzy</div>
        <div class="header-right">
            <form class="search-box" method="GET" action="">
                <input type="text" name="username" placeholder="Search for a user" required>
                <button type="submit">Search</button>
            </form>
            <div class="actions">
                <a href="profile.php">Profile/Login</a>
                <?php if ($_SESSION['user']['role'] === 'musician'): ?>
                    <button type="button" id="listServiceBtn">List a New Service</button>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Main content area -->
    <div class="main-wrapper">
        <div class="hero-section">
            <div class="hero-left-content">
                <div class="hero-left">
                    <h1>Spin your sound,<br>book your vibe.</h1>
                    <h3>Noyzyy connects you with talented performers at a moment's notice</h3>
                    <section class="search-section">
                      <form id="header-search-people" class="form-area" method="GET" action="search_results.php" novalidate autocomplete="off">
                        <div class="row">
                          <div class="col-md-10">
                            <div class="styled-input wide multi">
                              <!-- Genre -->
                              <div class="first-name">
                                <select name="genre" id="genre">
                                  <option value="">Any Genre</option>
                                  <?php foreach ($genres as $genre): ?>
                                    <option value="<?= htmlspecialchars($genre['id']) ?>" <?= isset($_GET['genre']) && $_GET['genre'] === $genre['id'] ? 'selected' : '' ?>>
                                      <?= htmlspecialchars($genre['name']) ?>
                                    </option>
                                  <?php endforeach; ?>
                                </select>
                                <label>Genre</label>
                                <svg class="chevron-down"><use href="#chevron-icon"></use></svg>
                              </div>

                              <!-- Max Price -->
                              <div class="last-name">
                                <input type="number" name="max_price" id="max_price" step="1" min="0" placeholder=" " />
                                <label>Max Price (€)</label>
                                <svg class="icon--check"><use href="#check-icon"></use></svg>
                                <svg class="icon--error"><use href="#error-icon"></use></svg>
                              </div>

                              <!-- Min Duration -->
                              <div class="city">
                                <input type="number" name="min_duration" id="min_duration" min="0" placeholder=" " />
                                <label>Min Duration</label>
                                <svg class="icon--check"><use href="#check-icon"></use></svg>
                                <svg class="icon--error"><use href="#error-icon"></use></svg>
                              </div>

                              <!-- Min Rating -->
                              <div class="state">
                                <select name="min_rating" id="min_rating">
                                  <option value="">Any Rating</option>
                                  <option value="1">1+</option>
                                  <option value="2">2+</option>
                                  <option value="3">3+</option>
                                  <option value="4">4+</option>
                                  <option value="5">5</option>
                                </select>
                                <label>Min Rating</label>
                                <svg class="chevron-down"><use href="#chevron-icon"></use></svg>
                              </div>
                            </div>
                        </div>
                    <div class="col-md-2 no-pad-left-10">
                        <button type="submit" name="search" class="primary-btn serach-btn">SEARCH</button>
                    </div>
                </div>
            </form>
            </section>
    </div>
            </div>
            <div class="hero-right">
                <img src="../uploads/band.png" alt="Rock On" style="max-width:600px; max-height:600px;">
            </div>
        </div>

        <!-- Add this to your HTML where you want the search form -->

        <!-- Success message -->
        <?php if (isset($_GET['success'])): ?>
            <?php if ($_GET['success'] === 'service_created'): ?>
                <p style="color: green; text-align:center;"><strong>Service successfully created!</strong></p>
            <?php elseif ($_GET['success'] === 'payment_successful'): ?>
                <p style="color: green; text-align:center;"><strong>Payment successful! The service has been added to your profile.</strong></p>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Error message -->
        <?php if (isset($_GET['error'])): ?>
            <p style="color: red; text-align:center; background-color: #ffebee; padding: 10px; border-radius: 5px; margin: 10px 0;">
                <strong>Error:</strong> <?= htmlspecialchars($_GET['error']) ?>
            </p>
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
    <div id="paymentModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <div class="modal-layout">
                <div class="service-card">
                    <h3 id="modalServiceTitle"></h3>
                    <p id="modalMusicianNames"></p>
                    <p id="modalDescription"></p>
                    <p>Genre: <span id="modalGenre"></span></p>
                    <p>Price per hour: €<span id="modalPricePerHour"></span></p>
                    <p>Average Rating: <span id="modalRating"></span>/5</p>
                    <p>Min Duration: <span id="modalMinDuration"></span> minutes</p>
                    <p>Max Duration: <span id="modalMaxDuration"></span> minutes</p>
                    <div id="modalMedia"></div>
                </div>
                <div class="duration-section">
                    <h3>Select Duration</h3>
                    <div class="slider-container">
                        <input type="range" id="durationSlider" min="0" max="0" value="0">
                        <div class="duration-display">
                            <span>Duration: </span>
                            <span id="durationValue">0</span>
                            <span> minutes</span>
                        </div>
                    </div>
                    <div class="total-price">
                        <span>Total Price: €</span>
                        <span id="totalPrice">0.00</span>
                    </div>
                    <form id="paymentForm" action="payment_page.php" method="GET">
                        <input type="hidden" id="modalServiceId" name="service_id">
                        <input type="hidden" id="modalDuration" name="duration">
                        <label for="event_date"><strong>Select Date & Time:</strong></label>
                        <input type="datetime-local" id="event_date" name="event_date" required style="margin-bottom:10px;">
                        <div id="date-error" style="color:red;display:none;margin-bottom:10px;"></div>
                        <button type="submit" id="proceedToCheckout" class="checkout-btn">Proceed to Checkout</button>
                    </form>
                </div>
            </div>
        </div>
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
    <div id="listServiceModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <form id="listServiceForm" method="POST" action="process_service.php" enctype="multipart/form-data" class="service-form">
                <h1>List a New Service</h1>
                <input type="hidden" name="service_id" id="service_id">
                <div class="form-columns">
                    <div class="form-col">
                        <label for="title">Service Title:</label>
                        <input type="text" name="title" id="title" required>

                        <label for="description">Description:</label>
                        <textarea name="description" id="description" required></textarea>

                        <label for="genre">Music Genre:</label>
                        <select name="genre_id" id="genre" required>
                            <option value="">Select a Genre</option>
                            <?php foreach ($genres as $genre): ?>
                                <option value="<?= htmlspecialchars($genre['id']) ?>">
                                    <?= htmlspecialchars($genre['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <label for="price_per_hour">Hourly Rate (€):</label>
                        <input type="number" step="0.01" min="1" name="price_per_hour" id="price_per_hour" required>
                    </div>
                    <div class="form-col">
                        <label for="min_duration">Minimum Booking (min):</label>
                        <input type="number" name="min_duration_minutes" id="min_duration" min="1" required>

                        <label for="max_duration">Maximum Booking (min):</label>
                        <input type="number" name="max_duration_minutes" id="max_duration" min="1" required>

                        <label for="musician_search">Add Other Musicians:</label>
                        <div style="display: flex; align-items: center;">
                            <input type="text" id="musician_search" placeholder="Search username...">
                            <button type="button" id="add_musician_btn">Add</button>
                        </div>
                        <ul id="musician_list"></ul>
                        <input type="hidden" name="mentioned_users" id="mentioned_users">

                        <label for="media">Upload a Sample (Image/Video):</label>
                        <input type="file" name="media" id="media" accept="image/*,video/*">
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit">Publish Service</button>
                </div>
            </form>
        </div>
    </div>

    <script src="../java/username_search.js"></script>
    <script src="../java/payment.js"></script>
    <script src="../java/payment_modal.js"></script>
    <script src="../java/list_service_modal.js"></script>
</body>
</html>