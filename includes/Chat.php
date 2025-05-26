<?php
class Chat {
    private $pdo;
    private $userId;
    private $otherUserId;
    private $serviceId;

    public function __construct($pdo, $userId = null, $otherUserId = null, $serviceId = null) {
        $this->pdo = $pdo;
        $this->userId = $userId;
        $this->otherUserId = $otherUserId;
        $this->serviceId = $serviceId;
    }

    public function isChatAllowed() {
        if ($this->serviceId) {
            $stmt = $this->pdo->prepare("SELECT GROUP_CONCAT(musician_id) AS musician_ids FROM service_musicians WHERE service_id = ?");
            $stmt->execute([$this->serviceId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $musicianIds = $row && $row['musician_ids'] ? explode(',', $row['musician_ids']) : [];
            
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM custom_offers WHERE service_id = ? AND ((sender_id = ? AND recipient_id = ?) OR (sender_id = ? AND recipient_id = ?))");
            $stmt->execute([$this->serviceId, $this->userId, $this->otherUserId, $this->otherUserId, $this->userId]);
            $hasOffers = $stmt->fetchColumn() > 0;
            
            return $this->userId == $_SESSION['user']['id'] || 
                   $this->otherUserId == $_SESSION['user']['id'] || 
                   in_array($_SESSION['user']['id'], $musicianIds) || 
                   $hasOffers;
        }
        
        return $this->userId == $_SESSION['user']['id'] || $this->otherUserId == $_SESSION['user']['id'];
    }

    public function getMessages() {
        $query = "
            SELECT m.*, u.username AS sender_username
            FROM messages m
            JOIN users u ON m.sender_id = u.id
            WHERE ((m.sender_id = :user1 AND m.recipient_id = :user2) OR (m.sender_id = :user2 AND m.recipient_id = :user1))
        ";
        $params = ['user1' => $this->userId, 'user2' => $this->otherUserId];

        if ($this->serviceId) {
            $query .= " AND m.service_id = :service_id";
            $params['service_id'] = $this->serviceId;
        } else {
            $query .= " AND m.service_id IS NULL";
        }

        $query .= " ORDER BY m.sent_at ASC";
        $stmt = $this->pdo->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getOffers() {
        if (!$this->serviceId) {
            return [];
        }

        $stmt = $this->pdo->prepare("
            SELECT * FROM custom_offers 
            WHERE service_id = ? 
            AND ((sender_id = ? AND recipient_id = ?) OR (sender_id = ? AND recipient_id = ?)) 
            ORDER BY created_at ASC
        ");
        $stmt->execute([
            $this->serviceId, 
            $this->userId, 
            $this->otherUserId, 
            $this->otherUserId, 
            $this->userId
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function sendMessage($content) {
        if (empty($content)) {
            return false;
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO messages (sender_id, recipient_id, service_id, content) 
            VALUES (?, ?, ?, ?)
        ");
        return $stmt->execute([$this->userId, $this->otherUserId, $this->serviceId, $content]);
    }

    public function sendOffer($amount) {
        if ($amount <= 0 || !$this->serviceId) {
            return false;
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO custom_offers (service_id, sender_id, recipient_id, offer_amount) 
            VALUES (?, ?, ?, ?)
        ");
        return $stmt->execute([$this->serviceId, $this->userId, $this->otherUserId, $amount]);
    }

    public function handleOffer($offerId, $action) {
        if (!in_array($action, ['accepted', 'declined'])) {
            return false;
        }

        $stmt = $this->pdo->prepare("UPDATE custom_offers SET status = ? WHERE id = ?");
        return $stmt->execute([$action, $offerId]);
    }

    public function getOtherUserInfo() {
        $stmt = $this->pdo->prepare("SELECT username FROM users WHERE id = ?");
        $stmt->execute([$this->otherUserId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getChats($userId) {
        $sql = "SELECT DISTINCT 
                    u.id as other_user_id,
                    u.username,
                    u.profile_picture,
                    m.service_id,
                    s.title as service_title,
                    (SELECT content FROM messages 
                     WHERE ((sender_id = ? AND recipient_id = u.id) 
                            OR (sender_id = u.id AND recipient_id = ?))
                     AND (service_id = m.service_id OR (service_id IS NULL AND m.service_id IS NULL))
                     ORDER BY sent_at DESC LIMIT 1) as last_message,
                    (SELECT sent_at FROM messages 
                     WHERE ((sender_id = ? AND recipient_id = u.id) 
                            OR (sender_id = u.id AND recipient_id = ?))
                     AND (service_id = m.service_id OR (service_id IS NULL AND m.service_id IS NULL))
                     ORDER BY sent_at DESC LIMIT 1) as last_timestamp
                FROM messages m
                JOIN users u ON (m.sender_id = u.id OR m.recipient_id = u.id)
                LEFT JOIN services s ON m.service_id = s.id
                WHERE (m.sender_id = ? OR m.recipient_id = ?)
                AND u.id != ?
                ORDER BY last_timestamp DESC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$userId, $userId, $userId, $userId, $userId, $userId, $userId]);
        return $stmt->fetchAll();
    }

    public function getServiceChats($serviceId) {
        $sql = "SELECT DISTINCT 
                    u.id as user_id,
                    u.username,
                    u.profile_picture,
                    (SELECT content FROM messages 
                     WHERE service_id = ? 
                     AND (sender_id = u.id OR recipient_id = u.id)
                     ORDER BY sent_at DESC LIMIT 1) as last_message,
                    (SELECT sent_at FROM messages 
                     WHERE service_id = ? 
                     AND (sender_id = u.id OR recipient_id = u.id)
                     ORDER BY sent_at DESC LIMIT 1) as last_timestamp
                FROM messages m
                JOIN users u ON (m.sender_id = u.id OR m.recipient_id = u.id)
                WHERE m.service_id = ?
                ORDER BY last_timestamp DESC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$serviceId, $serviceId, $serviceId]);
        return $stmt->fetchAll();
    }

    public function markMessagesAsRead($userId, $otherUserId, $serviceId = null) {
        // Note: The messages table doesn't have an is_read column
        // This function is kept for future implementation
        return true;
    }

    public function getUnreadCount($userId) {
        // Note: The messages table doesn't have an is_read column
        // This function is kept for future implementation
        return [];
    }
} 