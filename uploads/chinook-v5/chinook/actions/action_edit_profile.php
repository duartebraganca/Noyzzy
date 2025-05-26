<?php
declare(strict_types=1);

require_once(__DIR__ . '/../includes/session.php');

require_once(__DIR__ . '/../database/customer.class.php');

if (!Session::getInstance()->isLoggedIn())
    die(header('Location: /'));

$username = Session::getInstance()->getUser()['Username'];

if ($_FILES["photo"]["tmp_name"])
    move_uploaded_file($_FILES["photo"]["tmp_name"], "../images/users/$username.jpg");

$customer = Customer::get_customer_by_username($username);

$customer->first_name = $_POST['first_name'];
$customer->last_name = $_POST['last_name'];

$customer->update();

header("Location: ../pages/profile.php");
?>