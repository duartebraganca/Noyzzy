<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}
$pdo = new PDO('sqlite:../database/database.db');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$serviceId = $_GET['service_id'] ?? null;
if (!$serviceId) {
    echo "Invalid service.";
    exit();
}

// Fetch service info
$stmt = $pdo->prepare("SELECT title, price_per_hour, min_duration_minutes, max_duration_minutes FROM services WHERE id = ?");
$stmt->execute([$serviceId]);
$service = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$service) {
    echo "Service not found.";
    exit();
}

// Set default duration to min
$selectedDuration = $service['min_duration_minutes'] ?? 30;

// Fetch service authors
$stmt = $pdo->prepare("SELECT musician_id FROM service_musicians WHERE service_id = ?");
$stmt->execute([$serviceId]);
$authorIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
$isAuthor = in_array($_SESSION['user']['id'], $authorIds);

// Fetch most recent accepted custom offer for this service 
$stmt = $pdo->prepare("SELECT offer_amount FROM custom_offers WHERE service_id = ? AND status = 'accepted' ORDER BY created_at DESC LIMIT 1");
$stmt->execute([$serviceId]);
$customOffer = $stmt->fetchColumn();

// Handle payment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Still need to see if it makes sense to implement the payment logic
    header("Location: homepage.php?success=payment_done");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment for <?= htmlspecialchars($service['title']) ?></title>
    <link rel="stylesheet" href="/styles/list_service.css">
</head>
<body>
    <form method="POST" class="service-form" id="payment-form">
        <h1>Payment for <?= htmlspecialchars($service['title']) ?></h1>
        <?php if (!$isAuthor): ?>
        <div class="form-columns">
            <div class="form-col">
                <label for="duration-slider">Choose Duration (minutes):</label>
                <input type="range" name="duration" id="duration-slider"
                    min="<?= $service['min_duration_minutes'] ?>"
                    max="<?= $service['max_duration_minutes'] ?>"
                    step="1"
                    value="<?= $selectedDuration ?>">
                <input type="number" id="duration-number"
                    min="<?= $service['min_duration_minutes'] ?>"
                    max="<?= $service['max_duration_minutes'] ?>"
                    step="1"
                    value="<?= $selectedDuration ?>"
                    style="width: 60px; margin-left: 10px;"> min

                <p><strong>Final Price:</strong> €<span id="final-price"
                    data-price-per-hour="<?= htmlspecialchars($customOffer !== false && $customOffer !== null ? $customOffer : $service['price_per_hour']) ?>">
                    <?= number_format((($customOffer !== false && $customOffer !== null ? $customOffer : $service['price_per_hour']) * $service['min_duration_minutes'] / 60), 2) ?>
                </span></p>
                <h2>Billing Information</h2>
                <label for="billing_name">Full Name:</label>
                <input type="text" name="billing_name" id="billing_name" required>
                <label for="billing_address">Address:</label>
                <input type="text" name="billing_address" id="billing_address" required>
                <label for="billing_city">City:</label>
                <input type="text" name="billing_city" id="billing_city" required>
                <label for="billing_postal">Postal Code:</label>
                <input type="text" name="billing_postal" id="billing_postal" required>
                <label for="billing_country">Country:</label>
                <input type="text" name="billing_country" id="billing_country" required>
            </div>
            <div class="form-col">
                <h2>Card Details</h2>
                <label>Card Number:</label>
                <input type="text" name="card_number" maxlength="19" required>
                <label>Expiration Date:</label>
                <input type="text" name="exp_date" placeholder="MM/YY" maxlength="5" required>
                <label>CVV:</label>
                <input type="text" name="cvv" maxlength="4" required>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit">Finish Payment</button>
            <button type="button" onclick="window.location.href='homepage.php'">Cancel</button>
        </div>
        <?php endif; ?>
    </form>
    <script src="payment_page.js"></script>
</body>
</html>