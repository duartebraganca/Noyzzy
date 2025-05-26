<?php
declare(strict_types=1);

require_once(__DIR__ . '/../includes/session.php');

$session = Session::getInstance();
$session->logout();

die(header('Location: /pages/login.php'));