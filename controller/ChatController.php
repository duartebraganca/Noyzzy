
    <?php
    class ChatController {
        private $pdo;
        
        public function __construct() {
            $this->pdo = new PDO('sqlite:' . __DIR__ . '/../database/database.db');
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        }
        
        public function getRecipientInfo($recipientId) {
            if (!$recipientId) return null;
            
            $stmt = $this->pdo->prepare("SELECT id, username FROM users WHERE id = ?");
            $stmt->execute([$recipientId]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        }
        
        public function checkAccess($senderId, $recipientId, $serviceId) {
            // Simple access check - can be enhanced later
            return true;
        }
        
        public function handleMessageSubmission($senderId, $recipientId, $serviceId, $content) {
            if (empty(trim($content))) return false;
            
            $stmt = $this->pdo->prepare(
                "INSERT INTO messages (sender_id, recipient_id, service_id, content, sent_at) 
                 VALUES (?, ?, ?, ?, datetime('now'))"
            );
            return $stmt->execute([$senderId, $recipientId, $serviceId, $content]);
        }
        
        public function handleOfferSubmission($serviceId, $senderId, $recipientId, $amount) {
            if ($amount <= 0) return false;
            
            $stmt = $this->pdo->prepare(
                "INSERT INTO custom_offers (service_id, sender_id, recipient_id, offer_amount, status, created_at) 
                 VALUES (?, ?, ?, ?, 'pending', datetime('now'))"
            );
            return $stmt->execute([$serviceId, $senderId, $recipientId, $amount]);
        }
        
        public function handleOfferAction($offerId, $action) {
            if (!in_array($action, ['accepted', 'declined'])) return false;
            
            $stmt = $this->pdo->prepare("UPDATE custom_offers SET status = ? WHERE id = ?");
            return $stmt->execute([$action, $offerId]);
        }
        
        public function getMessages($senderId, $recipientId, $serviceId) {
            $query = "
                SELECT m.*, u.username as sender_username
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
        
        public function getOffers($serviceId, $senderId, $recipientId) {
            if (!$serviceId) return [];
            
            $stmt = $this->pdo->prepare("
                SELECT * FROM custom_offers 
                WHERE service_id = ? 
                AND ((sender_id = ? AND recipient_id = ?) OR (sender_id = ? AND recipient_id = ?))
                ORDER BY created_at ASC
            ");
            $stmt->execute([$serviceId, $senderId, $recipientId, $recipientId, $senderId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        /**
         * Check if a user is the author of a service
         * 
         * @param int $serviceId The service ID
         * @param int $userId The user ID
         * @return bool Whether the user is an author of the service
         */
        public function checkServiceAuthor($serviceId, $userId) {
            $stmt = $this->pdo->prepare("
                SELECT 1 FROM service_musicians 
                WHERE service_id = ? AND musician_id = ?
            ");
            
            $stmt->execute([$serviceId, $userId]);
            return $stmt->fetchColumn() ? true : false;
        }
    }
    ?>
</body>
</html>