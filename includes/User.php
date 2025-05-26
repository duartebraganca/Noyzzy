<?php
declare(strict_types=1);

class User {
    private PDO $pdo;

    public function __construct(?PDO $pdo = null) {
        if ($pdo === null) {
            if (!isset($GLOBALS['pdo'])) {
                throw new Exception("Database connection not available");
            }
            $pdo = $GLOBALS['pdo'];
        }
        $this->pdo = $pdo;
    }

    /**
     * Authenticate a user
     * @param string $username Username
     * @param string $password Password
     * @return array User data
     * @throws Exception If authentication fails
     */
    public function authenticate(string $username, string $password): array {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            throw new Exception("Invalid username or password.");
        }

        return [
            'id' => $user['id'],
            'name' => $user['name'],
            'username' => $user['username'],
            'email' => $user['email'],
            'role' => $user['role'],
            'profile_picture' => $user['profile_picture']
        ];
    }

    /**
     * Register a new user
     * @param array $data User data
     * @return array Created user data
     * @throws Exception If registration fails
     */
    public function register(array $data): array {
        try {
            $this->pdo->beginTransaction();

            // Check if username already exists
            $stmt = $this->pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$data['username']]);
            if ($stmt->fetch()) {
                throw new Exception("Username already exists.");
            }

            // Check if email already exists
            $stmt = $this->pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$data['email']]);
            if ($stmt->fetch()) {
                throw new Exception("Email already exists.");
            }

            // Create user
            $stmt = $this->pdo->prepare("
                INSERT INTO users (name, username, email, password_hash, role, profile_picture)
                VALUES (?, ?, ?, ?, ?, 'default.jpg')
            ");
            $stmt->execute([
                $data['name'],
                $data['username'],
                $data['email'],
                password_hash($data['password'], PASSWORD_DEFAULT),
                $data['role']
            ]);

            $userId = $this->pdo->lastInsertId();

            // Create musician profile if role is musician
            if ($data['role'] === 'musician') {
                $stmt = $this->pdo->prepare("
                    INSERT INTO musician_profiles (user_id, bio, location, genres, instruments)
                    VALUES (?, '', '', '[]', '[]')
                ");
                $stmt->execute([$userId]);
            }

            $this->pdo->commit();

            return [
                'id' => $userId,
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'],
                'role' => $data['role'],
                'profile_picture' => 'default.jpg'
            ];

        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Get user by ID
     * @param int $userId User ID
     * @return array|null User data or null if not found
     */
    public function getById(int $userId): ?array {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Get user by username
     * @param string $username Username
     * @return array|null User data or null if not found
     */
    public function getByUsername(string $username): ?array {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
} 