<?php
class Message {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    public function saveMessage($senderId, $recipientId, $serviceId, $content) {
        $stmt = $this->pdo->prepare(
            "INSERT INTO messages (sender_id, recipient_id, service_id, content) 
             VALUES (?, ?, ?, ?)"
        );
        return $stmt->execute([$senderId, $recipientId, $serviceId, $content]);
    }
    
    public function getMessagesBetweenUsers($senderId, $recipientId, $serviceId) {
        $query = "
            SELECT m.*, u.username AS sender_username
            FROM messages m
            JOIN users u ON m.sender_id = u.id
            WHERE ((m.sender_id = :user1 AND m.recipient_id = :user2) 
                  OR (m.sender_id = :user2 AND m.recipient_id = :user1))
        ";
        
        $params = ['user1' => $senderId, 'user2' => $recipientId];
        
        if ($serviceId) {
            $query .= " AND m.service_id = :service_id";
            $params['service_id'] = $serviceId;
        } else {
            $query .= " AND m.service_id IS NULL";
        }
        
        $query .= " ORDER BY m.sent_at ASC";
        $stmt = $this->pdo->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}