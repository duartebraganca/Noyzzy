<?php
declare(strict_types=1);

require_once(__DIR__ . '/../database/artist.class.php');
require_once(__DIR__ . '/../database/album.class.php');

require_once(__DIR__ . '/../templates/common.tpl.php');
require_once(__DIR__ . '/../templates/artist.tpl.php');
require_once(__DIR__ . '/../templates/album.tpl.php');

$artist = Artist::getArtist((int)$_GET['id']);
$albums = Album::getArtistAlbums((int)$_GET['id']);

drawHeader($artist->name);
drawArtist($artist);
drawAlbumList($albums);
drawFooter();
?>