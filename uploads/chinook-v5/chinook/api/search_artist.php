<?php
declare(strict_types=1);

require_once(__DIR__ . '/../database/artist.class.php');

$artists = Artist::getArtistsBySearch($_GET['search'], 20);

echo json_encode($artists)
?>