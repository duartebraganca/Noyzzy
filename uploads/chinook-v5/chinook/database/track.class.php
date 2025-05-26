<?php
declare(strict_types=1);
require_once(__DIR__ . '/../includes/database.php');

class Track {
    public int $id;
    public string $name;
    public int $album_id;
    public string $composer;
    public int $duration;
    public float $price;


    public function __construct(int $id, string $name, int $album_id, ?string $composer, int $duration, float $price) {
        $this->id = $id;
        $this->name = $name;
        $this->album_id = $album_id;
        $this->composer = $composer ?? 'No composer';
        $this->duration = $duration;
        $this->price = $price;
    }


    public static function getAlbumTracks(int $album_id): array {
        $db = Database::getInstance();

        $stmt = $db->prepare('SELECT * FROM Track WHERE AlbumId = ? ORDER BY TrackId');
        $stmt->execute([$album_id]);

        $tracks = [];

        while ($track = $stmt->fetch()) {
            $tracks[] = new Track($track['TrackId'], $track['Name'], $track['AlbumId'], $track['Composer'], $track['Milliseconds'], $track['UnitPrice']);
        }

        return $tracks;
    }

    public static function getTrack(int $track_id): Track {
        $db = Database::getInstance();

        $stmt = $db->prepare('SELECT * FROM Track WHERE TrackID = ?');
        $stmt->execute([$track_id]);

        $track = $stmt->fetch();

        return new Track($track['TrackId'], $track['Name'], $track['AlbumId'], $track['Composer'], $track['Milliseconds'], $track['UnitPrice']);
    }

    public function update() {
        $db = Database::getInstance();

        $stmt = $db->prepare('UPDATE Track SET Name = ?, Composer = ?, Milliseconds = ?, UnitPrice = ? WHERE TrackId = ?');

        $stmt->execute([$this->name, $this->composer, $this->duration, $this->price, $this->id]);
    }
}