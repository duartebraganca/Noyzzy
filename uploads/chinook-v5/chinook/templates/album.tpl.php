<?php
declare(strict_types=1);

require_once(__DIR__ . '/../database/album.class.php');
?>

<?php function drawAlbum(Album $album, Artist $artist) { ?>
    <section id="album">
        <h2><?=htmlspecialchars($album->title)?> by <?=htmlspecialchars($artist->name)?></h2>
    </section>
<?php } ?>

<?php function drawAlbumList(array $albums) { ?>
    <section id="albums">
        <ul class="flex square">
            <?php foreach ($albums as $album) { ?>
                <li>
                    <article>
                        <a href="view_album.php?id=<?=$album->id?>">
                            <img src="https://picsum.photos/200?album=<?=$album->id?>" width="200" height="200">
                            <?=htmlspecialchars($album->title)?>
                        </a>
                    </article>
                </li>
            <?php } ?>
        </ul>
    </section>
<?php } ?>
