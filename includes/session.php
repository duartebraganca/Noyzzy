<?php
declare(strict_types=1);

class Session {
    private static ?Session $instance = null;
    private array $user;

    private function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $this->user = $_SESSION['user'] ?? [];
    }

    public static function getInstance(): Session {
        if (self::$instance === null) {
            self::$instance = new Session();
        }
        return self::$instance;
    }

    public function isLoggedIn(): bool {
        return !empty($this->user);
    }

    public function getUser(): array {
        return $this->user;
    }

    public function getUserId(): ?int {
        return $this->user['id'] ?? null;
    }

    public function getUserRole(): ?string {
        return $this->user['role'] ?? null;
    }

    public function login(array $user): void {
        $this->user = $user;
        $_SESSION['user'] = $user;
    }

    public function logout(): void {
        $this->user = [];
        session_destroy();
    }

    public function updateUserData(array $data): void {
        $this->user = array_merge($this->user, $data);
        $_SESSION['user'] = $this->user;
    }
} 