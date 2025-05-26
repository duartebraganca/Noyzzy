<?php
declare(strict_types=1);

require_once(__DIR__ . '/../includes/session.php');

require_once(__DIR__ . '/../database/track.class.php');
require_once(__DIR__ . '/../includes/session.php');

if (!Session::getInstance()->isLoggedIn())
    die(header('Location: /'));

$id = (int) $_POST['id'];

$track = Track::getTrack($id);

if ($track !== null) {
    $track->name = $_POST['name'];
    $track->composer = $_POST['composer'];
    $track->duration = (int) $_POST['duration'];
    $track->price = (float) $_POST['price'];

    $track->update();
}

header("Location: ../pages/view_album.php?id=$track->album_id");
?>