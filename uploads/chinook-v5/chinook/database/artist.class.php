<?php
declare(strict_types=1);
require_once(__DIR__ . '/../includes/database.php');

class Artist {
    public int $id;
    public string $name;

    public function __construct(int $id, string $name) {
        $this->id = $id;
        $this->name = $name;
    }

    public static function getArtist(int $id): Artist {
        $db = Database::getInstance();

        $stmt = $db->prepare('SELECT * FROM Artist WHERE ArtistId = ?');
        $stmt->execute([$id]);
    
        $artist = $stmt->fetch();

        return new Artist($artist['ArtistId'], $artist['Name']);
    }

    public static function getAllArtists(int $count): array {
        $db = Database::getInstance();

        $stmt = $db->prepare('SELECT * FROM Artist LIMIT ?');
        $stmt->execute([$count]);

        $artists = [];

        while ($artist = $stmt->fetch()) {
            $artists[] = new Artist($artist['ArtistId'], $artist['Name']);
        }

        return $artists;
    }

    public static function getArtistsBySearch(string $search, int $count): array {
        $db = Database::getInstance();

        $stmt = $db->prepare('SELECT * FROM Artist WHERE Name LIKE ? LIMIT ?');
        $stmt->execute(["$search%", $count]);

        $artists = [];

        while ($artist = $stmt->fetch()) {
            $artists[] = new Artist($artist['ArtistId'], $artist['Name']);
        }

        return $artists;
    }
}