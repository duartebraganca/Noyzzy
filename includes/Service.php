<?php
class Service {
    private $pdo;
    private $data;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    public function getAllServices() {
        $stmt = $this->pdo->query("
            SELECT s.*, g.name as genre,
                GROUP_CONCAT(u.name || ' (' || u.username || ')', ', ') AS musician_names,
                GROUP_CONCAT(u.id, ',') AS musician_ids,
                AVG(r.rating) as avg_rating
            FROM services s
            LEFT JOIN genres g ON s.genre_id = g.id
            LEFT JOIN service_musicians sm ON s.id = sm.service_id
            LEFT JOIN users u ON sm.musician_id = u.id
            LEFT JOIN reviews r ON s.id = r.service_id
            GROUP BY s.id
            ORDER BY s.created_at DESC
        ");
        return $stmt->fetchAll();
    }
    
    public function getAcceptedOfferAmount($serviceId, $userId) {
        $stmt = $this->pdo->prepare("
            SELECT offer_amount 
            FROM custom_offers 
            WHERE service_id = ? 
            AND status = 'accepted'
            AND (sender_id = ? OR recipient_id = ?)
            ORDER BY created_at DESC 
            LIMIT 1
        ");
        $stmt->execute([$serviceId, $userId, $userId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['offer_amount'] : null;
    }
    
    public function getServiceById($id) {
        $stmt = $this->pdo->prepare("
            SELECT s.*, g.name as genre,
                GROUP_CONCAT(u.name || ' (' || u.username || ')', ', ') AS musician_names,
                GROUP_CONCAT(u.id, ',') AS musician_ids,
                AVG(r.rating) as avg_rating
            FROM services s
            LEFT JOIN genres g ON s.genre_id = g.id
            LEFT JOIN service_musicians sm ON s.id = sm.service_id
            LEFT JOIN users u ON sm.musician_id = u.id
            LEFT JOIN reviews r ON s.id = r.service_id
            WHERE s.id = ?
            GROUP BY s.id
        ");
        $stmt->execute([$id]);
        $this->data = $stmt->fetch();
        return $this->data;
    }
    
    public function createService($data) {
        $stmt = $this->pdo->prepare("
            INSERT INTO services (
                title, description, genre_id, price_per_hour,
                min_duration_minutes, max_duration_minutes, media_path
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $data['title'],
            $data['description'],
            $data['genre_id'],
            $data['price_per_hour'],
            $data['min_duration_minutes'],
            $data['max_duration_minutes'],
            $data['media_path'] ?? null
        ]);
        
        return $this->pdo->lastInsertId();
    }
    
    public function addMusicianToService($serviceId, $musicianId) {
        $stmt = $this->pdo->prepare("
            INSERT INTO service_musicians (service_id, musician_id)
            VALUES (?, ?)
        ");
        return $stmt->execute([$serviceId, $musicianId]);
    }
    
    public function updateServiceRating($serviceId) {
        $stmt = $this->pdo->prepare("
            UPDATE services 
            SET average_rating = (
                SELECT AVG(rating) 
                FROM service_ratings 
                WHERE service_id = ?
            )
            WHERE id = ?
        ");
        return $stmt->execute([$serviceId, $serviceId]);
    }

    // Getters for sanitized and formatted data
    public function getId() {
        return $this->data ? htmlspecialchars($this->data['id']) : null;
    }

    public function getTitle() {
        return $this->data ? htmlspecialchars($this->data['title']) : '';
    }

    public function getDescription() {
        return $this->data ? htmlspecialchars($this->data['description']) : '';
    }

    public function getGenre() {
        return $this->data ? htmlspecialchars($this->data['genre']) : '';
    }

    public function getPricePerHour() {
        return $this->data ? (float)$this->data['price_per_hour'] : 0.0;
    }

    public function getFormattedPrice($customOffer = null) {
        $price = $customOffer !== null ? $customOffer : $this->getPricePerHour();
        return '€' . number_format($price, 2);
    }

    public function getMinDuration() {
        return $this->data ? (int)$this->data['min_duration_minutes'] : 0;
    }

    public function getMaxDuration() {
        return $this->data ? (int)$this->data['max_duration_minutes'] : 0;
    }

    public function getMediaPath() {
        return $this->data && $this->data['media_path'] ? htmlspecialchars($this->data['media_path']) : null;
    }

    public function getAverageRating() {
        if (!$this->data || $this->data['avg_rating'] === null) {
            return null;
        }
        return number_format((float)$this->data['avg_rating'], 1);
    }

    public function getMusicianNames() {
        return $this->data ? explode(', ', $this->data['musician_names']) : [];
    }

    public function getMusicianIds() {
        return $this->data ? explode(',', $this->data['musician_ids']) : [];
    }

    public function isAuthor($userId) {
        return in_array($userId, $this->getMusicianIds());
    }

    public function getServiceUrl() {
        return 'service.php?id=' . $this->getId();
    }

    public function getChatInboxUrl() {
        return 'service_chat_inbox.php?service_id=' . $this->getId();
    }

    public function getChatUrl($userId) {
        return 'chat.php?user_id=' . htmlspecialchars($userId) . '&service_id=' . $this->getId();
    }
} 