<?php
declare(strict_types=1);

require_once(__DIR__ . '/../includes/config.php');
require_once(__DIR__ . '/../includes/session.php');
require_once(__DIR__ . '/../includes/User.php');

require_once(__DIR__ . '/../templates/customer.tpl.php');

$session = Session::getInstance();

if ($session->isLoggedIn()) {
    die(header('Location: /pages/homepage.php'));
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        $user = new User($GLOBALS['pdo']);
        $userData = $user->authenticate($_POST['username'], $_POST['password']);
        $session->login($userData);
        die(header('Location: /pages/homepage.php'));
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

drawLoginForm();