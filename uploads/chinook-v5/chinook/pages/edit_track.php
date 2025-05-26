<?php
declare(strict_types=1);

require_once(__DIR__ . '/../includes/session.php');

require_once(__DIR__ . '/../database/artist.class.php');
require_once(__DIR__ . '/../database/album.class.php');

require_once(__DIR__ . '/../templates/common.tpl.php');
require_once(__DIR__ . '/../templates/track.tpl.php');

if (!Session::getInstance()->isLoggedIn())
    die(header('Location: /'));

$track = Track::getTrack((int)$_GET['id']);

drawHeader($track->name);
drawEditTrack($track);
drawFooter();
?>