<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}
$pdo = new PDO('sqlite:../database/database.db');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$serviceId = $_GET['service_id'] ?? null;
$duration = $_GET['duration'] ?? null;

if (!$serviceId || !$duration) {
    echo "Missing required parameters.";
    exit();
}

// Fetch service info
$stmt = $pdo->prepare("
    SELECT s.*, 
           g.name as genre_name,
           GROUP_CONCAT(u.name || ' (' || u.username || ')', ', ') AS musician_names,
           GROUP_CONCAT(u.id) AS musician_ids
    FROM services s
    LEFT JOIN genres g ON s.genre_id = g.id
    LEFT JOIN service_musicians sm ON s.id = sm.service_id
    LEFT JOIN users u ON sm.musician_id = u.id
    WHERE s.id = ?
    GROUP BY s.id
");
$stmt->execute([$serviceId]);
$service = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$service) {
    echo "Service not found.";
    exit();
}

// Calculate total price
$hours = $duration / 60;
$totalPrice = $service['price_per_hour'] * $hours;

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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Page</title>
    <link rel="stylesheet" href="../styles/list_service.css">
</head>
<body>
    <div class="service-form">
        <h1>Payment Details</h1>
        
        <div class="form-columns">
            <!-- Service Details Section -->
            <div class="form-col">
                <div>
                    <label for="service_title">Service Title:</label>
                    <input type="text" id="service_title" value="<?= htmlspecialchars($service['title']) ?>" readonly>
                </div>

                <div>
                    <label for="musicians">Musicians:</label>
                    <input type="text" id="musicians" value="<?= htmlspecialchars($service['musician_names']) ?>" readonly>
                </div>

                <div>
                    <label for="genre">Genre:</label>
                    <input type="text" id="genre" value="<?= htmlspecialchars($service['genre_name']) ?>" readonly>
                </div>

                <div>
                    <label for="description">Description:</label>
                    <textarea id="description" readonly><?= htmlspecialchars($service['description']) ?></textarea>
                </div>

                <?php if (!empty($service['media_path'])): ?>
                    <div>
                        <label>Service Media:</label>
                        <img src="<?= htmlspecialchars($service['media_path']) ?>" alt="Service Media" style="max-width: 200px; max-height: 200px;">
                    </div>
                <?php endif; ?>

                <div>
                    <label for="duration">Duration:</label>
                    <input type="text" id="duration" value="<?= htmlspecialchars($duration) ?> minutes" readonly>
                </div>

                <div>
                    <label for="price_per_hour">Price per Hour:</label>
                    <input type="text" id="price_per_hour" value="€<?= htmlspecialchars($service['price_per_hour']) ?>" readonly>
                </div>

                <div>
                    <label for="total_price">Total Price:</label>
                    <input type="text" id="total_price" value="€<?= number_format($totalPrice, 2) ?>" readonly>
                </div>
            </div>

            <!-- Billing Details Section -->
            <div class="form-col">
                <h2>Billing Information</h2>
                <div>
                    <label for="card_number">Card Number:</label>
                    <input type="text" id="card_number" name="card_number" required maxlength="19" placeholder="1234 5678 9012 3456">
                </div>

                <div>
                    <label for="exp_date">Expiration Date:</label>
                    <input type="text" id="exp_date" name="exp_date" required maxlength="5" placeholder="MM/YY">
                </div>

                <div>
                    <label for="cvv">CVV:</label>
                    <input type="text" id="cvv" name="cvv" required maxlength="4" placeholder="123">
                </div>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit">Complete Payment</button>
            <a href="homepage.php">
                <button type="button">Back to Home Page</button>
            </a>
        </div>
    </div>

    <script>
        // Format card number with spaces
        document.getElementById('card_number').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
            let formattedValue = '';
            for(let i = 0; i < value.length; i++) {
                if(i > 0 && i % 4 === 0) {
                    formattedValue += ' ';
                }
                formattedValue += value[i];
            }
            e.target.value = formattedValue;
        });

        // Format expiration date
        document.getElementById('exp_date').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
            if(value.length >= 2) {
                value = value.substring(0,2) + '/' + value.substring(2);
            }
            e.target.value = value;
        });

        // Only allow numbers in CVV
        document.getElementById('cvv').addEventListener('input', function(e) {
            e.target.value = e.target.value.replace(/[^0-9]/gi, '');
        });
    </script>
</body>
</html>