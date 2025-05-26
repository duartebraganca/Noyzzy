<?php
declare(strict_types=1);

require_once(__DIR__ . '/../database/artist.class.php');
require_once(__DIR__ . '/../database/album.class.php');
require_once(__DIR__ . '/../database/track.class.php');

require_once(__DIR__ . '/../templates/common.tpl.php');
require_once(__DIR__ . '/../templates/album.tpl.php');
require_once(__DIR__ . '/../templates/track.tpl.php');

$album = Album::getAlbum((int)$_GET['id']);
$artist = Artist::getArtist($album->artist_id);
$tracks = Track::getAlbumTracks($album->id);

drawHeader($artist->name);
drawAlbum($album, $artist);
drawTrackList($tracks);
drawFooter();
?>