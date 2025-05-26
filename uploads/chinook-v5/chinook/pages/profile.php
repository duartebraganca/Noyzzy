<?php
declare(strict_types=1);

require_once(__DIR__ . '/../includes/session.php');

require_once(__DIR__ . '/../database/customer.class.php');

require_once(__DIR__ . '/../templates/common.tpl.php');
require_once(__DIR__ . '/../templates/customer.tpl.php');

if (!Session::getInstance()->isLoggedIn())
    die(header('Location: /'));

$username = Session::getInstance()->getUser()['Username'];
$customer = Customer::get_customer_by_username($username);

drawHeader('Profile');
drawProfileForm($customer);
drawFooter();
?>