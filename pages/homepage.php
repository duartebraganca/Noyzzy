<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/Service.php';
require_once __DIR__ . '/../includes/Genre.php';

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    // Store the current URL in session for redirect after login
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    header("Location: login.php");
    exit();
}

// Include specific CSS files for this page
$page_css = [
    'css/list_service_modal.css',
    'css/payment_modal.css'
];

// Include specific JavaScript files for this page
$page_js = [
    'java/payment_modal.js',
    'java/list_service_modal.js'
];

// Initialize classes
$service = new Service($pdo);
$genre = new Genre($pdo);

// Fetch all genres
$genres = $genre->getAllGenres();

// Fetch all services
$allServices = $service->getAllServices();

// Handle user search
if (isset($_GET['username'])) {
    $searchedUsername = sanitize_input($_GET['username']);
    $user = get_user_by_id($pdo, $searchedUsername);
    
    if ($user) {
        header("Location: profile.php?id=" . $user['id']);
        exit();
    } else {
        $error = "User not found. Please try again.";
    }
}

// Handle search form submission
if ($_SERVER["REQUEST_METHOD"] == "GET" && isset($_GET['search'])) {
    header("Location: search_results.php?" . http_build_query($_GET));
    exit();
}

require_once __DIR__ . '/../templates/header.php';
?>

<div class="main-wrapper">
    <div class="hero-section">
        <div class="hero-left-content">
            <div class="hero-left">
                <h1>Spin your sound,<br>book your vibe.</h1>
                <h3>Noyzyy connects you with talented performers at a moment's notice</h3>
                <?php if (is_authenticated() && $_SESSION['user']['role'] === 'musician'): ?>
                    <button type="button" id="listServiceBtn" class="list-service-button">List a New Service</button>
                <?php endif; ?>
                <section class="search-section">
                    <!-- Service Search Form -->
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
                                    </div>

                                    <!-- Max Price -->
                                    <div class="last-name">
                                        <input type="number" name="max_price" id="max_price" step="1" min="0" placeholder=" " />
                                        <label>Max Price (€)</label>
                                    </div>

                                    <!-- Min Duration -->
                                    <div class="city">
                                        <input type="number" name="min_duration" id="min_duration" min="0" placeholder=" " />
                                        <label>Min Duration</label>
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
            <img src="/uploads/band.png" alt="Rock On" style="max-width:600px; max-height:600px;">
        </div>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <?php if ($_GET['success'] === 'service_created'): ?>
            <p class="success-message">Service successfully created!</p>
        <?php elseif ($_GET['success'] === 'payment_successful'): ?>
            <p class="success-message">Payment successful! The service has been added to your profile.</p>
        <?php endif; ?>
    <?php endif; ?>

    <?php if (isset($error)): ?>
        <p class="error-message"><?= $error ?></p>
    <?php endif; ?>

    <!-- All Services Section -->
    <h2 class="section-title">All Services</h2>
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
                    $musicians = generate_musician_links($names, $ids, $service['id'], $_SESSION['user']['id']);
                    ?>
                    <p><strong>Musicians:</strong> <?= $musicians ? implode(', ', $musicians) : '—' ?></p>
                    <p><?= htmlspecialchars($service['description']) ?></p>
                    <p>Genre: <?= htmlspecialchars($service['genre']) ?></p>
                    <?php
                    $customOffer = get_accepted_offer_amount($pdo, $service['id'], $_SESSION['user']['id'], $ids);
                    ?>
                    <p>Price per Hour: <?= format_service_price($service['price_per_hour'], $customOffer) ?></p>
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
                        <img src="/<?= htmlspecialchars($service['media_path']) ?>" alt="Service Media" class="service-media">
                    <?php endif; ?>
                    
                    <?php
                    $isAuthor = in_array($_SESSION['user']['id'], $ids);
                    echo generate_service_actions(
                        $isAuthor,
                        $service['id'],
                        $service['price_per_hour'],
                        $service['min_duration_minutes'],
                        $service['max_duration_minutes']
                    );
                    ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="no-services">No services available.</p>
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
                    <button type="submit" id="proceedToCheckout" class="checkout-btn">Proceed to Checkout</button>
                </form>
            </div>
        </div>
    </div>
</div>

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
                    <div class="musician-search">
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

<?php require_once __DIR__ . '/../templates/footer.php'; ?>