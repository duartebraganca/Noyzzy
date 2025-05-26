<?php
//only being used in service once
function updateUserRating($pdo, $serviceId) {
    // Get all musicians associated with this service
    $stmt = $pdo->prepare("
        SELECT DISTINCT sm.musician_id
        FROM service_musicians sm
        WHERE sm.service_id = ?
    ");
    $stmt->execute([$serviceId]);
    $musicians = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // For each musician, calculate their new average rating
    foreach ($musicians as $musicianId) {
        $stmt = $pdo->prepare("
            SELECT COALESCE(AVG(r.rating), 0) as avg_rating
            FROM reviews r
            JOIN services s ON r.service_id = s.id
            JOIN service_musicians sm ON s.id = sm.service_id
            WHERE sm.musician_id = ?
        ");
        $stmt->execute([$musicianId]);
        $avgRating = $stmt->fetch(PDO::FETCH_COLUMN);

        // Update the musician's rating
        $stmt = $pdo->prepare("
            UPDATE users 
            SET rating = ?
            WHERE id = ?
        ");
        $stmt->execute([$avgRating, $musicianId]);
    }
}

