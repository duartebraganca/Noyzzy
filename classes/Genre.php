<?php
/**
 * Class Genre
 *
 * Handles operations related to genres in the application.
 * Establishes a connection to the SQLite database and provides methods
 * to retrieve genre information.
 *
 * 
 */
class Genre {
    private $pdo;
    
    public function __construct() {
        $this->pdo = new PDO('sqlite:../database/database.db');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }
    
    public function getAllGenres() {
        $stmt = $this->pdo->query("SELECT id, name FROM genres ORDER BY name ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
}