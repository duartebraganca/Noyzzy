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
 *     Initializes the Service class by creating a PDO connection to the SQLite database
 *     and setting error mode to exception.
 *
 * getAllServices():
 *     Retrieves all services from the database, including their details, genre, average rating,
 *     associated musicians' names and IDs, and orders them by creation date (most recent first).
 *
 * getCustomOffer($serviceId, $userId):
 *     Fetches the most recent accepted custom offer amount for a given service and user,
 *     considering both sender and recipient roles.
 *
 * getUserIdByUsername($username):
 *     Returns the user ID corresponding to the provided username, or false if not found.
 */

<?php
class Service {
    private $pdo;
    
    public function __construct() {
        $this->pdo = new PDO('sqlite:../database/database.db');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }
    
    public function getAllServices() {
        $stmt = $this->pdo->query("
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
            ORDER BY s.created_at DESC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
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
    
}