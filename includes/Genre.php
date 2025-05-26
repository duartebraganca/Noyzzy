<?php
class Genre {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    public function getAllGenres() {
        $stmt = $this->pdo->query("SELECT id, name FROM genres ORDER BY name ASC");
        return $stmt->fetchAll();
    }
    
    public function getGenreById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM genres WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    public function createGenre($name) {
        $stmt = $this->pdo->prepare("INSERT INTO genres (name) VALUES (?)");
        return $stmt->execute([$name]);
    }
} 