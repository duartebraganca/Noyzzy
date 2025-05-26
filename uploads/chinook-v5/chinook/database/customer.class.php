<?php
declare(strict_types=1);
require_once(__DIR__ . '/../includes/database.php');

require_once(__DIR__ . '/../database/customer.class.php');

class Customer {
    public int $id;
    public string $first_name;
    public string $last_name;
    public string $username;

    public function __construct(int $id, string $first_name, string $last_name, string $username) {
        $this->id = $id;

        $this->first_name = $first_name;
        $this->last_name = $last_name;
        $this->username = $username;
    }

    public static function create($first_name, $last_name, $username, $password) {
        $db = Database::getInstance();
        $stmt = $db->prepare('INSERT INTO Customer (FirstName, LastName, Username, Password) VALUES (?, ?, ?, ?)');
        $stmt->execute([$first_name, $last_name, $username, sha1($password)]);
    }

    public static function get_customer_by_username_password($username, $password) {
        $db = Database::getInstance();
        $stmt = $db->prepare('SELECT * FROM Customer WHERE username = ? AND password = ?');
        $stmt->execute([$username, sha1($password)]);

        return $stmt->fetch();
    }

    public static function get_customer_by_username($username) {
        $db = Database::getInstance();
        $stmt = $db->prepare('SELECT * FROM Customer WHERE username = ?');
        $stmt->execute([$username]);

        $customer = $stmt->fetch();

        return new Customer($customer['CustomerId'], $customer['FirstName'], $customer['LastName'], $customer['Username']);
    }

    public function update() {
        $db = Database::getInstance();

        $stmt = $db->prepare('UPDATE Customer SET FirstName = ?, LastName = ? WHERE CustomerId = ?');

        $stmt->execute([$this->first_name, $this->last_name, $this->id]);
    }
}