<?php
declare(strict_types=1);

require_once(__DIR__ . '/../includes/session.php');

require_once(__DIR__ . '/../database/customer.class.php');

if (Session::getInstance()->isLoggedIn())
    die(header('Location: /'));

$first_name = $_POST['first_name'];
$last_name = $_POST['last_name'];
$username = preg_replace("/[^a-zA-Z\s]/", '', $_POST['username']);
$password = $_POST['password'];

Customer::create($first_name, $last_name, $username, $password);

header('Location: /');
?>
