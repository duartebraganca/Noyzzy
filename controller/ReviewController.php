<?php
class ReviewController {
    private $pdo;
    
    public function __construct() {
        $this->pdo = new PDO('sqlite:../database/database.db');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }
    
    public function getServiceReviews($serviceId) {
        $stmt = $this->pdo->prepare("
            SELECT r.*, u.name, u.username, r.client_id
            FROM reviews r
            LEFT JOIN users u ON r.client_id = u.id
            WHERE r.service_id = ?
            ORDER BY r.created_at DESC
        ");
        $stmt->execute([$serviceId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getUserReview($serviceId, $userId) {
        $stmt = $this->pdo->prepare("SELECT * FROM reviews WHERE service_id = ? AND client_id = ?");
        $stmt->execute([$serviceId, $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function canUserReview($serviceId, $userId) {
        $stmt = $this->pdo->prepare("
            SELECT p.status 
            FROM purchases p 
            WHERE p.service_id = ? AND p.client_id = ?
        ");
        $stmt->execute([$serviceId, $userId]);
        $purchase = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $purchase && $purchase['status'] === 'completed';
    }
    
    public function saveReview($serviceId, $userId, $rating, $comment) {
        // Check if user can review
        if (!$this->canUserReview($serviceId, $userId)) {
            return false;
        }
        
        // Check if review already exists
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM reviews WHERE service_id = ? AND client_id = ?");
        $stmt->execute([$serviceId, $userId]);
        
        if ($stmt->fetchColumn() == 0) {
            $stmt = $this->pdo->prepare("INSERT INTO reviews (service_id, client_id, rating, comment) VALUES (?, ?, ?, ?)");
            $stmt->execute([$serviceId, $userId, $rating, $comment]);
        } else {
            $stmt = $this->pdo->prepare("UPDATE reviews SET rating = ?, comment = ?, created_at = CURRENT_TIMESTAMP WHERE service_id = ? AND client_id = ?");
            $stmt->execute([$rating, $comment, $serviceId, $userId]);
        }
        
        return true;
    }
}
?>