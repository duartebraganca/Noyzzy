<?php
declare(strict_types=1);
require_once(__DIR__ . '/../includes/database.php');

class Album {
    public int $id;
    public string $title;
    public int $artist_id;

    public function __construct(int $id, string $title, int $artist_id) {
        $this->id = $id;
        $this->title = $title;
        $this->artist_id = $artist_id;
    }

    public static function getAlbum(int $id): Album {
        $db = Database::getInstance();

        $stmt = $db->prepare('SELECT * FROM Album WHERE AlbumId = ?');
        $stmt->execute([$id]);
    
        $album = $stmt->fetch();

        return new Album($album['AlbumId'], $album['Title'], $album['ArtistId']);
    }

    public static function getArtistAlbums(int $id): array {
        $db = Database::getInstance();

        $stmt = $db->prepare('SELECT * FROM Album WHERE ArtistId = ?');
        $stmt->execute([$id]);

        $albums = [];

        while ($album = $stmt->fetch()) {
            $albums[] = new Album($album['AlbumId'], $album['Title'], $album['ArtistId']);
        }

        return $albums;
    }
}