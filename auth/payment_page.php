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
</head>
<body>
    <h1>Payment for <?= htmlspecialchars($service['title']) ?></h1>
    <?php if (!$isAuthor): ?>
    <form method="POST" id="payment-form">
        <label for="duration-slider">Choose Duration (minutes):</label><br>
        <input type="range" name="duration" id="duration-slider" min="<?= $service['min_duration_minutes'] ?>" max="<?= $service['max_duration_minutes'] ?>" step="1" value="<?= $selectedDuration ?>">
        <input type="number" id="duration-number" min="<?= $service['min_duration_minutes'] ?>" max="<?= $service['max_duration_minutes'] ?>" step="1" value="<?= $selectedDuration ?>" style="width: 60px; margin-left: 10px;"> min<br>
        <p><strong>Final Price:</strong> €<span id="final-price" data-price-per-hour="<?= htmlspecialchars($customOffer !== false && $customOffer !== null ? $customOffer : $service['price_per_hour']) ?>"><?= number_format((($customOffer !== false && $customOffer !== null ? $customOffer : $service['price_per_hour']) * $service['min_duration_minutes'] / 60), 2) ?></span></p>
        <hr>
        <h2>Billing Information</h2>
        <label for="billing_name">Full Name:</label><br>
        <input type="text" name="billing_name" id="billing_name" required><br>
        <label for="billing_address">Address:</label><br>
        <input type="text" name="billing_address" id="billing_address" required><br>
        <label for="billing_city">City:</label><br>
        <input type="text" name="billing_city" id="billing_city" required><br>
        <label for="billing_postal">Postal Code:</label><br>
        <input type="text" name="billing_postal" id="billing_postal" required><br>
        <label for="billing_country">Country:</label><br>
        <input type="text" name="billing_country" id="billing_country" required><br>
        <hr>
        <h2>Card Details</h2>
        <label>Card Number:</label><br>
        <input type="text" name="card_number" maxlength="19" required><br>
        <label>Expiration Date:</label><br>
        <input type="text" name="exp_date" placeholder="MM/YY" maxlength="5" required><br>
        <label>CVV:</label><br>
        <input type="text" name="cvv" maxlength="4" required><br>
        <button type="submit">Finish Payment</button>
    </form>
    <a href="homepage.php"><button type="button">Cancel</button></a>
    <?php endif; ?>
    <script src="payment_page.js"></script>
</body>
</html>