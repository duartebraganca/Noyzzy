<?php
declare(strict_types=1);

require_once(__DIR__ . '/../includes/session.php');

require_once(__DIR__ . '/../database/customer.class.php');

if (Session::getInstance()->isLoggedIn())
    die(header('Location: /'));

$username = $_POST['username'];
$password = $_POST['password'];

$customer = Customer::get_customer_by_username_password($username, $password);

if ($customer) Session::getInstance()->login($customer);

header('Location: /');
?>