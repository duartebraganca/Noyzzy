<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

include 'templates/dashboard.html';
$content = ob_get_clean();

echo str_replace(['{{name}}', '{{role}}'], [$user['name'], $user['role']], $content);
