<?php
declare(strict_types=1);

class Profile {
    private PDO $pdo;
    private int $userId;

    public function __construct(PDO $pdo, int $userId) {
        $this->pdo = $pdo;
        $this->userId = $userId;
    }

    public function getUserData(): ?array {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$this->userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function getMusicianProfile(): ?array {
        $stmt = $this->pdo->prepare('SELECT * FROM musician_profiles WHERE user_id = ?');
        $stmt->execute([$this->userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function getAllGenres(): array {
        $stmt = $this->pdo->query('SELECT * FROM genres ORDER BY name');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCurrentGenres(): array {
        $stmt = $this->pdo->prepare('
            SELECT g.name 
            FROM genres g 
            JOIN user_genres ug ON g.id = ug.genre_id 
            WHERE ug.user_id = ?
        ');
        $stmt->execute([$this->userId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function getCurrentInstruments(): array {
        $stmt = $this->pdo->prepare('
            SELECT instrument 
            FROM user_instruments 
            WHERE user_id = ?
        ');
        $stmt->execute([$this->userId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function updateProfile(array $data, array $files = []): void {
        $this->pdo->beginTransaction();
        try {
            // Update basic user info
            $stmt = $this->pdo->prepare('
                UPDATE users 
                SET name = ?, username = ?, email = ?
                WHERE id = ?
            ');
            $stmt->execute([
                $data['name'],
                $data['username'],
                $data['email'],
                $this->userId
            ]);

            // Update password if provided
            if (!empty($data['password'])) {
                $stmt = $this->pdo->prepare('
                    UPDATE users 
                    SET password = ? 
                    WHERE id = ?
                ');
                $stmt->execute([
                    password_hash($data['password'], PASSWORD_DEFAULT),
                    $this->userId
                ]);
            }

            // Handle profile picture upload
            if (!empty($files['profile_picture']['name'])) {
                $uploadDir = __DIR__ . '/../uploads/profile_pictures/';
                if (!file_exists($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }

                $fileName = uniqid() . '_' . basename($files['profile_picture']['name']);
                $uploadFile = $uploadDir . $fileName;

                if (move_uploaded_file($files['profile_picture']['tmp_name'], $uploadFile)) {
                    $stmt = $this->pdo->prepare('
                        UPDATE users 
                        SET profile_picture = ? 
                        WHERE id = ?
                    ');
                    $stmt->execute([$fileName, $this->userId]);
                }
            }

            // Update musician profile if user is a musician
            $userData = $this->getUserData();
            if ($userData['role'] === 'musician') {
                $stmt = $this->pdo->prepare('
                    INSERT INTO musician_profiles (user_id, bio, location)
                    VALUES (?, ?, ?)
                    ON DUPLICATE KEY UPDATE
                    bio = VALUES(bio),
                    location = VALUES(location)
                ');
                $stmt->execute([
                    $this->userId,
                    $data['bio'] ?? '',
                    $data['location'] ?? ''
                ]);

                // Update genres
                $this->pdo->prepare('DELETE FROM user_genres WHERE user_id = ?')->execute([$this->userId]);
                if (!empty($data['genres'])) {
                    $stmt = $this->pdo->prepare('
                        INSERT INTO user_genres (user_id, genre_id)
                        SELECT ?, id FROM genres WHERE name = ?
                    ');
                    foreach ($data['genres'] as $genre) {
                        $stmt->execute([$this->userId, $genre]);
                    }
                }

                // Update instruments
                $this->pdo->prepare('DELETE FROM user_instruments WHERE user_id = ?')->execute([$this->userId]);
                if (!empty($data['instruments'])) {
                    $instruments = array_map('trim', explode(',', $data['instruments']));
                    $stmt = $this->pdo->prepare('
                        INSERT INTO user_instruments (user_id, instrument)
                        VALUES (?, ?)
                    ');
                    foreach ($instruments as $instrument) {
                        if (!empty($instrument)) {
                            $stmt->execute([$this->userId, $instrument]);
                        }
                    }
                }
            }

            $this->pdo->commit();
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
} 