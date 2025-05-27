<?php
class User {
    private $pdo;
    
    public function __construct() {
        require_once __DIR__ . '/../database/connection.php';
        $this->pdo = getDatabaseConnection();
    }
    
    public function getUserByUsername($username) {
        try {
            $stmt = $this->pdo->prepare("SELECT id, username, name FROM users WHERE username = ?");
            $stmt->execute([$username]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error finding user: " . $e->getMessage());
            return false;
        }
    }
}