<?php
require_once __DIR__ . '/../classes/Genre.php';
require_once __DIR__ . '/../classes/Service.php';
require_once __DIR__ . '/../classes/User.php';

class ProfileController {
    private $pdo;
    private $genreModel;
    private $serviceModel;
    private $userModel;
    
    public function __construct() {
        $this->pdo = new PDO('sqlite:../database/database.db');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->genreModel = new Genre();
        $this->serviceModel = new Service();
        $this->userModel = new User();
    }
    
    public function getUserProfile($userId) {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } 
    
    public function getMusicianProfile($userId) {
        $stmt = $this->pdo->prepare("SELECT * FROM musician_profiles WHERE user_id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function getUserServices($userId, $userRole, $activeTab = 'ongoing') {
        if ($userRole === 'musician') {
            switch ($activeTab) {
                case 'ongoing':
                    return $this->getMusicianActiveServices($userId);
                case 'finished':
                    return $this->getMusicianFinishedServices($userId);
                case 'purchased':
                    return $this->getPurchasedServices($userId);
            }
        } else {
            return $this->getPurchasedServices($userId);
        }

        $serviceModel = new Service();
        foreach ($services as &$service) {
            $service = $serviceModel->attachReviews($service);
        }
        return $services;
    }
    
    private function getMusicianActiveServices($userId) {
        $query = "SELECT s.*, g.name as genre_name,
                GROUP_CONCAT(u.name || ' (' || u.username || ')', ', ') AS musician_names,
                (SELECT COUNT(*) FROM purchases p WHERE p.service_id = s.id) as total_purchases,
                (SELECT COUNT(*) FROM purchases p WHERE p.service_id = s.id AND p.status = 'completed') as completed_purchases,
                (SELECT COUNT(*) FROM purchases p WHERE p.service_id = s.id AND p.status = 'pending') as pending_purchases
            FROM services s
            LEFT JOIN genres g ON s.genre_id = g.id
            LEFT JOIN service_musicians sm ON s.id = sm.service_id
            LEFT JOIN users u ON sm.musician_id = u.id
            WHERE sm.musician_id = ? AND s.available = TRUE
            GROUP BY s.id
            ORDER BY s.created_at DESC";
        
        $stmt = $this->pdo->prepare($query);
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    private function getMusicianFinishedServices($userId) {
        $query = "SELECT s.*, g.name as genre_name,
                GROUP_CONCAT(u.name || ' (' || u.username || ')', ', ') AS musician_names,
                (SELECT COUNT(*) FROM purchases p WHERE p.service_id = s.id) as total_purchases,
                (SELECT COUNT(*) FROM purchases p WHERE p.service_id = s.id AND p.status = 'completed') as completed_purchases,
                (SELECT COUNT(*) FROM purchases p WHERE p.service_id = s.id AND p.status = 'pending') as pending_purchases
            FROM services s
            LEFT JOIN genres g ON s.genre_id = g.id
            LEFT JOIN service_musicians sm ON s.id = sm.service_id
            LEFT JOIN users u ON sm.musician_id = u.id
            WHERE sm.musician_id = ? AND s.available = FALSE
            GROUP BY s.id
            ORDER BY s.created_at DESC";
        
        $stmt = $this->pdo->prepare($query);
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    private function getPurchasedServices($userId) {
        $query = "SELECT s.*, g.name as genre_name,
                GROUP_CONCAT(u.name || ' (' || u.username || ')', ', ') AS musician_names,
                p.purchase_date, p.status as purchase_status, p.event_date
            FROM purchases p
            JOIN services s ON p.service_id = s.id
            LEFT JOIN genres g ON s.genre_id = g.id
            LEFT JOIN service_musicians sm ON s.id = sm.service_id
            LEFT JOIN users u ON sm.musician_id = u.id
            WHERE p.client_id = ?
            GROUP BY s.id, p.id
            ORDER BY p.purchase_date DESC";
        
        $stmt = $this->pdo->prepare($query);
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getAllGenres() {
        return $this->genreModel->getAllGenres();
    }

    /**
     * ADMIN METHODS
     * These methods should only be called when the current user is an admin
     */
    public function promoteToAdmin($userId, $currentAdminId) {
        if ($userId == $currentAdminId) {
            return false; // Can't promote yourself
        }
        
        try {
            $stmt = $this->pdo->prepare("UPDATE users SET role = 'admin' WHERE id = ?");
            return $stmt->execute([$userId]);
        } catch (PDOException $e) {
            error_log("Error promoting user to admin: " . $e->getMessage());
            return false;
        }
    }
    
    public function removeUser($userId, $currentUserId) {
        if ($userId == $currentAdminId) {
            return false;
        }
        
        try {
            $this->pdo->beginTransaction();
            
            // Delete related records
            $this->pdo->prepare("DELETE FROM services WHERE id IN (SELECT service_id FROM service_musicians WHERE musician_id = ?)")
                ->execute([$userId]);
            $this->pdo->prepare("DELETE FROM service_musicians WHERE musician_id = ?")
                ->execute([$userId]);
            $this->pdo->prepare("DELETE FROM purchases WHERE client_id = ? OR service_id IN (SELECT service_id FROM service_musicians WHERE musician_id = ?)")
                ->execute([$userId, $userId]);
            $this->pdo->prepare("DELETE FROM messages WHERE sender_id = ? OR recipient_id = ?)")
                ->execute([$userId, $userId]);
            $this->pdo->prepare("DELETE FROM musician_profiles WHERE user_id = ?")
                ->execute([$userId]);
            $this->pdo->prepare("DELETE FROM users WHERE id = ?")
                ->execute([$userId]);
            
            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("Error removing user: " . $e->getMessage());
            return false;
        }
    }

    public function removeService($serviceId) {
        try {
            $this->pdo->beginTransaction();
            
            // Delete service's purchases
            $stmt = $this->pdo->prepare("DELETE FROM purchases WHERE service_id = ?");
            $stmt->execute([$serviceId]);
            
            // Delete service's musicians
            $stmt = $this->pdo->prepare("DELETE FROM service_musicians WHERE service_id = ?");
            $stmt->execute([$serviceId]);
            
            // Delete service's messages
            $stmt = $this->pdo->prepare("DELETE FROM messages WHERE service_id = ?");
            $stmt->execute([$serviceId]);
            
            // Finally, delete the service
            $stmt = $this->pdo->prepare("DELETE FROM services WHERE id = ?");
            $stmt->execute([$serviceId]);
            
            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("Error removing service: " . $e->getMessage());
            return false;
        }
    }

    public function removeGenre($genreId) {
        try {
            $this->pdo->beginTransaction();
            
            // Update services to remove genre reference
            $stmt = $this->pdo->prepare("UPDATE services SET genre_id = NULL WHERE genre_id = ?");
            $stmt->execute([$genreId]);
            
            // Delete the genre
            $stmt = $this->pdo->prepare("DELETE FROM genres WHERE id = ?");
            $stmt->execute([$genreId]);
            
            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("Error removing genre: " . $e->getMessage());
            return false;
        }
    }

    public function addGenre($genreName) {
        try {
            $stmt = $this->pdo->prepare("INSERT INTO genres (name) VALUES (?)");
            return $stmt->execute([trim($genreName)]);
        } catch (PDOException $e) {
            error_log("Error adding genre: " . $e->getMessage());
            return false;
        }
    }

    public function convertToMusician($userId) {
        try {
            $this->pdo->beginTransaction();
            
            // Update user role to musician
            $stmt = $this->pdo->prepare("UPDATE users SET role = 'musician' WHERE id = ?");
            $stmt->execute([$userId]);
            
            // Create empty musician profile
            $stmt = $this->pdo->prepare("INSERT INTO musician_profiles (user_id, bio, location, genres, instruments) VALUES (?, '', '', '[]', '[]')");
            $stmt->execute([$userId]);
            
            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("Error converting to musician: " . $e->getMessage());
            return false;
        }
    }
    
}