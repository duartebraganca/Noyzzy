<?php
class Offer {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    public function createOffer($serviceId, $senderId, $recipientId, $amount) {
        $stmt = $this->pdo->prepare(
            "INSERT INTO custom_offers (service_id, sender_id, recipient_id, offer_amount) 
             VALUES (?, ?, ?, ?)"
        );
        return $stmt->execute([$serviceId, $senderId, $recipientId, $amount]);
    }
    
    public function updateOfferStatus($offerId, $status) {
        $stmt = $this->pdo->prepare("UPDATE custom_offers SET status = ? WHERE id = ?");
        return $stmt->execute([$status, $offerId]);
    }
    
    public function hasOffersBetweenUsers($serviceId, $user1, $user2) {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM custom_offers 
             WHERE service_id = ? 
             AND ((sender_id = ? AND recipient_id = ?) OR (sender_id = ? AND recipient_id = ?))"
        );
        $stmt->execute([$serviceId, $user1, $user2, $user2, $user1]);
        return $stmt->fetchColumn() > 0;
    }
    
    public function getOffersBetweenUsers($serviceId, $user1, $user2) {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM custom_offers 
             WHERE service_id = ? 
             AND ((sender_id = ? AND recipient_id = ?) OR (sender_id = ? AND recipient_id = ?))
             ORDER BY created_at ASC"
        );
        $stmt->execute([$serviceId, $user1, $user2, $user2, $user1]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}