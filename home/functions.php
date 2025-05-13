<?php
function getFilteredServices($pdo, $filters = []) {
    $sql = "SELECT s.*, 
                   ROUND(AVG(r.rating), 1) as avg_rating
            FROM services s
            LEFT JOIN reviews r ON r.service_id = s.id
            WHERE s.available = TRUE";

    $params = [];

    if (!empty($filters['genre'])) {
        $sql .= " AND s.genre = :genre";
        $params[':genre'] = $filters['genre'];
    }

    if (!empty($filters['min_price'])) {
        $sql .= " AND s.price_per_hour >= :min_price";
        $params[':min_price'] = $filters['min_price'];
    }

    if (!empty($filters['max_price'])) {
        $sql .= " AND s.price_per_hour <= :max_price";
        $params[':max_price'] = $filters['max_price'];
    }

    if (!empty($filters['max_duration'])) {
        $sql .= " AND s.max_duration_minutes <= :max_duration";
        $params[':max_duration'] = $filters['max_duration'];
    }

    if (!empty($filters['min_rating'])) {
        $sql .= " GROUP BY s.id HAVING AVG(r.rating) >= :min_rating";
        $params[':min_rating'] = $filters['min_rating'];
    } else {
        $sql .= " GROUP BY s.id";
    }

    $sql .= " ORDER BY avg_rating DESC NULLS LAST LIMIT 10"; // Trending services

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>