<?php

class Service {
    private $pdo;
    
    public function __construct() {
        $this->pdo = new PDO('sqlite:../database/database.db');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    // Shared base query (excluding WHERE and ORDER BY)
    private function buildBaseServiceQuery(): string {
        return "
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
                COALESCE((
                    SELECT GROUP_CONCAT(u.name || ' (' || u.username || ')', ', ')
                    FROM service_musicians sm
                    JOIN users u ON sm.musician_id = u.id
                    WHERE sm.service_id = s.id
                ), '—') AS musician_names,
                (
                    SELECT GROUP_CONCAT(u.id, ',')
                    FROM service_musicians sm
                    JOIN users u ON sm.musician_id = u.id
                    WHERE sm.service_id = s.id
                ) AS musician_ids
            FROM services s
            LEFT JOIN genres g ON s.genre_id = g.id
        ";
    }

    public function getAllServices() {
        $query = $this->buildBaseServiceQuery() . " ORDER BY s.created_at DESC";
        $stmt = $this->pdo->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function searchServices($criteria) {
        $params = [];
        $query = $this->buildBaseServiceQuery() . " WHERE 1=1";

        if (!empty($criteria['genre'])) {
            $query .= " AND s.genre_id = ?";
            $params[] = $criteria['genre'];
        }

        if (!empty($criteria['max_price'])) {
            $query .= " AND s.price_per_hour <= ?";
            $params[] = $criteria['max_price'];
        }

        if (!empty($criteria['min_duration'])) {
            $query .= " AND s.min_duration_minutes >= ?";
            $params[] = $criteria['min_duration'];
        }

        if (!empty($criteria['min_rating'])) {
            $query .= " AND (SELECT AVG(r.rating) FROM reviews r WHERE r.service_id = s.id) >= ?";
            $params[] = $criteria['min_rating'];
        }

        $query .= " ORDER BY avg_rating DESC, s.created_at DESC";

        try {
            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Search error: " . $e->getMessage());
            return [];
        }
    }

    public function getCustomOffer($serviceId, $userId) {
        $stmt = $this->pdo->prepare("
            SELECT offer_amount 
            FROM custom_offers 
            WHERE service_id = ? 
            AND (recipient_id = ? OR sender_id = ?) 
            AND status = 'accepted' 
            ORDER BY created_at DESC 
            LIMIT 1
        ");
        $stmt->execute([$serviceId, $userId, $userId]);
        return $stmt->fetchColumn();
    }
    
    public function getUserIdByUsername($username) {
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['id'] : false;
    }

    /**
     * Get reviews for a service
     * @param int $serviceId
     * @return array
     */
    public function getReviews($serviceId) {
        $stmt = $this->pdo->prepare("
            SELECT r.*, u.name as client_name
            FROM reviews r
            JOIN users u ON r.client_id = u.id
            WHERE r.service_id = ?
            ORDER BY r.created_at DESC
            LIMIT 3
        ");
        $stmt->execute([$serviceId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Attach reviews to a service array
     * @param array $service
     * @return array
     */
    public function attachReviews($service) {
        $service['reviews'] = $this->getReviews($service['id']);
        return $service;
    }
}
