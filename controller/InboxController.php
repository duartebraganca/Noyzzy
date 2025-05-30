<?php
class InboxController {
    private $pdo;
    
    public function __construct() {
        $this->pdo = new PDO('sqlite:' . __DIR__ . '/../database/database.db');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }
    
    public function isServiceAuthor($serviceId, $userId) {
        $stmt = $this->pdo->prepare("SELECT 1 FROM service_musicians WHERE service_id = ? AND musician_id = ?");
        $stmt->execute([$serviceId, $userId]);
        return $stmt->fetch() ? true : false;
    }
    
    public function getServiceInfo($serviceId) {
        $stmt = $this->pdo->prepare("SELECT title FROM services WHERE id = ?");
        $stmt->execute([$serviceId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function getServiceConversations($serviceId, $userId) {
        $stmt = $this->pdo->prepare("
            SELECT 
                conversations.user_id,
                users.username,
                MAX(COALESCE(last_message.sent_at, last_offer.created_at)) AS last_interaction,
                COALESCE(message_counts.count, 0) AS message_count,
                COALESCE(offer_counts.count, 0) AS offer_count
            FROM (
                SELECT 
                    CASE WHEN sender_id = :author THEN recipient_id ELSE sender_id END AS user_id
                FROM messages
                WHERE service_id = :service_id AND (sender_id = :author OR recipient_id = :author)
                UNION
                SELECT 
                    CASE WHEN sender_id = :author THEN recipient_id ELSE sender_id END AS user_id
                FROM custom_offers
                WHERE service_id = :service_id AND (sender_id = :author OR recipient_id = :author)
            ) AS conversations
            JOIN users ON users.id = conversations.user_id
            LEFT JOIN (
                SELECT 
                    CASE WHEN sender_id = :author THEN recipient_id ELSE sender_id END AS user_id,
                    MAX(sent_at) as sent_at
                FROM messages 
                WHERE service_id = :service_id AND (sender_id = :author OR recipient_id = :author)
                GROUP BY user_id
            ) AS last_message ON last_message.user_id = conversations.user_id
            LEFT JOIN (
                SELECT 
                    CASE WHEN sender_id = :author THEN recipient_id ELSE sender_id END AS user_id,
                    MAX(created_at) as created_at
                FROM custom_offers
                WHERE service_id = :service_id AND (sender_id = :author OR recipient_id = :author)
                GROUP BY user_id
            ) AS last_offer ON last_offer.user_id = conversations.user_id
            LEFT JOIN (
                SELECT 
                    CASE WHEN sender_id = :author THEN recipient_id ELSE sender_id END AS user_id,
                    COUNT(*) as count
                FROM messages
                WHERE service_id = :service_id AND (sender_id = :author OR recipient_id = :author)
                GROUP BY user_id
            ) AS message_counts ON message_counts.user_id = conversations.user_id
            LEFT JOIN (
                SELECT 
                    CASE WHEN sender_id = :author THEN recipient_id ELSE sender_id END AS user_id,
                    COUNT(*) as count
                FROM custom_offers
                WHERE service_id = :service_id AND (sender_id = :author OR recipient_id = :author)
                GROUP BY user_id
            ) AS offer_counts ON offer_counts.user_id = conversations.user_id
            GROUP BY conversations.user_id
            ORDER BY last_interaction DESC
        ");
        $stmt->execute(['service_id' => $serviceId, 'author' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function formatTimestamp($timestamp) {
        $lastInteraction = new DateTime($timestamp);
        $now = new DateTime();
        $interval = $now->diff($lastInteraction);
        
        if ($interval->days == 0) {
            return "Today, " . $lastInteraction->format('H:i');
        } elseif ($interval->days == 1) {
            return "Yesterday, " . $lastInteraction->format('H:i');
        } else {
            return $lastInteraction->format('M j, H:i');
        }
    }
}