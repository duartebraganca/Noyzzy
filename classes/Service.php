<?php
/**
 * Class "Service"
 *
 * Handles operations related to musical services, including fetching service details,
 * retrieving custom offers, and resolving user IDs by username.
 *
 * Responsibilities:
 * - Establishes a connection to the SQLite database.
 * - Provides methods to retrieve all available services with associated metadata.
 * - Retrieves the latest accepted custom offer for a specific service and user.
 * - Resolves a user's ID based on their username.
 *
 * Methods:
 * 
 * __construct():
 *     Initializes the Service class by creating a PDO connection to the SQLite database.
 *
 * getAllServices():
 *     Retrieves all services from the database, including their details, genre, average rating,
 *     associated musicians' names and IDs, and orders them by creation date (most recent first).
 *
 * buildBaseServiceQuery():
 *     Constructs the base SQL SELECT query for fetching service information, including
 *     service details, genre, average rating, and associated musicians. This query is
 *     used as a foundation for more specific queries (e.g., with filters or ordering).
 *
 * searchServices($criteria):
 *     Searches for services based on provided criteria such as genre, maximum price,
 *     minimum duration, and minimum rating. Dynamically builds the WHERE clause and
 *     executes the query with the appropriate parameters, returning matching services
 *     ordered by average rating and creation date.
 *
 * getCustomOffer($serviceId, $userId):
 *     Fetches the most recent accepted custom offer amount for a given service and user,
 *     considering both sender and recipient roles.
 *
 * getUserIdByUsername($username):
 *     Returns the user ID corresponding to the provided username, or false if not found.
 */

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
