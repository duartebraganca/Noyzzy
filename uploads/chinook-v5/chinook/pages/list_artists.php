<?php
declare(strict_types=1);

require_once(__DIR__ . '/../database/artist.class.php');

require_once(__DIR__ . '/../templates/common.tpl.php');
require_once(__DIR__ . '/../templates/artist.tpl.php');

$artists = Artist::getAllArtists(20);

$user = Session::getInstance()->getUser();

print_r($user->first_name);

drawHeader('Artists');
drawArtistList($artists);
drawFooter();
?>