<?php
// Security functions
function sanitize_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

function is_authenticated() {
    return isset($_SESSION['user']);
}

function require_login() {
    if (!is_authenticated()) {
        header("Location: /pages/login.php");
        exit();
    }
}

// User functions
function get_user_by_id($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function get_musician_profile($pdo, $user_id) {
    $stmt = $pdo->prepare("SELECT * FROM musician_profiles WHERE user_id = ?");
    $stmt->execute([$user_id]);
    return $stmt->fetch();
}

// Service functions
function get_service_by_id($pdo, $id) {
    $stmt = $pdo->prepare("
        SELECT s.*, g.name as genre_name,
            GROUP_CONCAT(u.name || ' (' || u.username || ')', ', ') AS musician_names
        FROM services s
        LEFT JOIN genres g ON s.genre_id = g.id
        LEFT JOIN service_musicians sm ON s.id = sm.service_id
        LEFT JOIN users u ON sm.musician_id = u.id
        WHERE s.id = ?
        GROUP BY s.id
    ");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

// File handling functions
function handle_file_upload($file, $target_dir) {
    if (!isset($file['error']) || is_array($file['error'])) {
        throw new RuntimeException('Invalid parameters.');
    }

    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            throw new RuntimeException('Exceeded filesize limit.');
        default:
            throw new RuntimeException('Unknown errors.');
    }

    if ($file['size'] > MAX_FILE_SIZE) {
        throw new RuntimeException('Exceeded filesize limit.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime_type = $finfo->file($file['tmp_name']);

    if (!in_array($mime_type, ALLOWED_IMAGE_TYPES)) {
        throw new RuntimeException('Invalid file format.');
    }

    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = sprintf('%s.%s', sha1_file($file['tmp_name']), $extension);
    $target_path = $target_dir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $target_path)) {
        throw new RuntimeException('Failed to move uploaded file.');
    }

    return $filename;
}

/**
 * Get the accepted offer amount for a service
 * @param PDO $pdo Database connection
 * @param int $serviceId Service ID
 * @param int $userId Current user ID
 * @param array $musicianIds Array of musician IDs
 * @return float|null The accepted offer amount or null if none exists
 */
function get_accepted_offer_amount($pdo, $serviceId, $userId, $musicianIds) {
    $isAuthor = in_array($userId, $musicianIds);
    if ($isAuthor || $userId != $musicianIds[0]) {
        $stmt = $pdo->prepare("SELECT offer_amount FROM custom_offers WHERE service_id = ? AND (recipient_id = ? OR sender_id = ?) AND status = 'accepted' ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$serviceId, $userId, $userId]);
        return $stmt->fetchColumn();
    }
    return null;
}

/**
 * Format service price display
 * @param float $price Original price
 * @param float|null $customOffer Custom offer amount if available
 * @return string Formatted price display
 */
function format_service_price($price, $customOffer) {
    $displayPrice = $customOffer !== false && $customOffer !== null ? $customOffer : $price;
    return '€' . htmlspecialchars($displayPrice);
}

/**
 * Generate musician links with chat buttons
 * @param array $names Array of musician names
 * @param array $ids Array of musician IDs
 * @param int $serviceId Service ID
 * @param int $currentUserId Current user's ID
 * @return array Array of formatted musician links
 */
function generate_musician_links($names, $ids, $serviceId, $currentUserId) {
    $musicians = [];
    for ($i = 0; $i < count($names); $i++) {
        if (isset($ids[$i]) && trim($names[$i]) !== '—') {
            $musicianLink = '<a href="profile.php?id=' . htmlspecialchars($ids[$i]) . '">' . htmlspecialchars($names[$i]) . '</a>';
            if ($currentUserId != $ids[$i]) {
                $musicianLink .= ' <a href="chat.php?user_id=' . htmlspecialchars($ids[$i]) . '&service_id=' . htmlspecialchars($serviceId) . '"><button type="button">Chat</button></a>';
            }
            $musicians[] = $musicianLink;
        }
    }
    return $musicians;
}

/**
 * Generate service action buttons
 * @param bool $isAuthor Whether the current user is the service author
 * @param int $serviceId Service ID
 * @param float $pricePerHour Price per hour
 * @param int $minDuration Minimum duration
 * @param int $maxDuration Maximum duration
 * @return string HTML for action buttons
 */
function generate_service_actions($isAuthor, $serviceId, $pricePerHour, $minDuration, $maxDuration) {
    if ($isAuthor) {
        return '<a href="service_chat_inbox.php?service_id=' . htmlspecialchars($serviceId) . '"><button type="button">View Service Chats</button></a>';
    }
    
    return '<button type="button" class="simulate-payment-btn" 
            data-service-id="' . htmlspecialchars($serviceId) . '"
            data-price-per-hour="' . htmlspecialchars($pricePerHour) . '"
            data-min-duration="' . htmlspecialchars($minDuration) . '"
            data-max-duration="' . htmlspecialchars($maxDuration) . '">
            Simulate Payment
        </button>';
} 