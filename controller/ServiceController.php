<?php
class ServiceController {
    private $pdo;
    
    public function __construct() {
        $this->pdo = new PDO('sqlite:../database/database.db');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }
    
    public function getServiceDetails($serviceId) {
        $stmt = $this->pdo->prepare("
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
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function isServiceAuthor($serviceId, $userId) {
        if (!$userId) return false;
        
        $stmt = $this->pdo->prepare("
            SELECT 1 FROM service_musicians 
            WHERE service_id = ? AND musician_id = ?
        ");
        $stmt->execute([$serviceId, $userId]);
        return $stmt->fetchColumn() ? true : false;
    }
    
    public function getServiceBuyers($serviceId) {
        $stmt = $this->pdo->prepare("
            SELECT p.*, u.name, u.username
            FROM purchases p
            JOIN users u ON p.client_id = u.id
            WHERE p.service_id = ?
            ORDER BY p.purchase_date DESC
        ");
        $stmt->execute([$serviceId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function deleteService($serviceId) {
        $stmt = $this->pdo->prepare("DELETE FROM services WHERE id = ?");
        return $stmt->execute([$serviceId]);
    }
    
    public function markBookingCompleted($purchaseId) {
        $stmt = $this->pdo->prepare("UPDATE purchases SET status = 'completed' WHERE id = ?");
        return $stmt->execute([(int)$purchaseId]);
    }
    
    public function updateServiceAvailability($serviceId, $available) {
        $stmt = $this->pdo->prepare("UPDATE services SET available = ? WHERE id = ?");
        return $stmt->execute([$available, $serviceId]);
    }
}
?>