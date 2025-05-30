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
$eventDate = $_GET['event_date'] ?? null;

if (!$serviceId || !$duration || !$eventDate) {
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
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_payment'])) {
    try {
        $pdo->beginTransaction();

        // Get the service details
        $stmt = $pdo->prepare("SELECT * FROM services WHERE id = ?");
        $stmt->execute([$serviceId]);
        $service = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$service) {
            throw new Exception("Service not found");
        }

        // Calculate total price
        $duration = $_POST['duration'];
        $totalPrice = ($duration / 60) * $service['price_per_hour'];

        // Before inserting, check if this date is already booked for this service
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM purchases WHERE service_id = ? AND event_date = ?");
        $stmt->execute([$serviceId, $eventDate]);
        if ($stmt->fetchColumn() > 0) {
            throw new Exception("Selected date is already booked for this service.");
        }

        // Insert into purchases table
        $stmt = $pdo->prepare("
            INSERT INTO purchases (service_id, client_id, event_date, duration, location, status, purchase_date)
            VALUES (?, ?, ?, ?, ?, 'pending', datetime('now'))
        ");
        $stmt->execute([$serviceId, $_SESSION['user']['id'], $eventDate, $duration, $location]);

        // Mark service as unavailable
        //$stmt = $pdo->prepare("UPDATE services SET available = FALSE WHERE id = ?");
        //$stmt->execute([$serviceId]);

        $pdo->commit();
        header("Location: homepage.php?success=payment_successful");
        exit();
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Payment failed: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Page</title>
    <link rel="stylesheet" href="../assets/css/list_service.css">
</head>
<body>
    <div class="service-form">
        <h1>Payment Details</h1>
        
        <?php if (isset($error)): ?>
            <div class="error-message" style="color: red; text-align: center; margin-bottom: 20px;">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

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
                <form id="paymentForm" method="POST" action="">
                    <h2>Payment Information</h2>
                    <input type="hidden" name="service_id" value="<?= htmlspecialchars($serviceId) ?>">
                    <input type="hidden" name="duration" value="<?= htmlspecialchars($duration) ?>">
                    <input type="hidden" name="total_price" value="<?= htmlspecialchars($totalPrice) ?>">

                    <div class="form-group">
                        <label for="card_number">Card Number:</label>
                        <input type="text" id="card_number" name="card_number" required maxlength="19" placeholder="1234 5678 9012 3456" pattern="[0-9\s]{19}" title="Please enter a valid 16-digit card number">
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="expiry_date">Expiry Date:</label>
                            <input type="text" id="expiry_date" name="expiry_date" required maxlength="5" placeholder="MM/YY" pattern="(0[1-9]|1[0-2])\/([0-9]{2})" title="Please enter a valid expiry date (MM/YY)">
                        </div>

                        <div class="form-group">
                            <label for="cvv">CVV:</label>
                            <input type="text" id="cvv" name="cvv" required maxlength="3" placeholder="123" pattern="[0-9]{3,4}" title="Please enter a valid 3 or 4 digit CVV">
                        </div>
                    </div>

                    <div class="form-actions" style="display: flex; gap: 10px; align-items: stretch;">
                        <button type="submit" name="confirm_payment" style="flex: 1; min-width: 120px; height: 48px;">Proceed</button>
                        <a href="homepage.php" style="flex: 1; text-decoration: none;">
                            <button type="button" style="width: 100%; height: 48px;">Cancel</button>
                        </a>
                    </div>
                        </a>
                    </div>
                    </div>
                </form>
            </div>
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

        // Format expiry date
        document.getElementById('expiry_date').addEventListener('input', function(e) {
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

        // Form validation
        document.getElementById('paymentForm').addEventListener('submit', function(e) {
            const requiredFields = this.querySelectorAll('[required]');
            let isValid = true;

            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.style.borderColor = 'red';
                } else {
                    field.style.borderColor = '';
                }
            });

            if (!isValid) {
                e.preventDefault();
                alert('Please fill in all required fields');
            }
        });

        // Clear red border when user starts typing
        document.querySelectorAll('input, select').forEach(field => {
            field.addEventListener('input', function() {
                this.style.borderColor = '';
            });
        });
    </script>
</body>
</html>