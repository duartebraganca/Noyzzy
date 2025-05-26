<?php
declare(strict_types=1);

require_once(__DIR__ . '/../includes/config.php');
require_once(__DIR__ . '/../includes/session.php');
require_once(__DIR__ . '/../includes/Profile.php');

require_once(__DIR__ . '/../templates/common.tpl.php');
require_once(__DIR__ . '/../templates/customer.tpl.php');

$session = Session::getInstance();

if (!$session->isLoggedIn()) {
    die(header('Location: /pages/login.php'));
}

$profile = new Profile($GLOBALS['pdo'], $session->getUserId());
$user = $profile->getUserData();

if (!$user) {
    die(header('Location: /pages/login.php'));
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        $profile->updateProfile($_POST, $_FILES);
        die(header('Location: /pages/profile.php'));
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get data for the form
$allGenres = $profile->getAllGenres();
$currentGenres = $profile->getCurrentGenres();
$currentInstruments = $profile->getCurrentInstruments();
$musicianProfile = $profile->getMusicianProfile();

$page_css = ['css/login_reg.css'];

drawHeader('Edit Profile');
if (isset($error)) {
    drawError($error);
}
drawEditProfileForm($user, $musicianProfile);
drawFooter();