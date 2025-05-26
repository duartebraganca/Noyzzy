<?php
declare(strict_types=1);

require_once(__DIR__ . '/../database/artist.class.php');
?>

<?php function drawArtist(Artist $artist) { ?>
    <section id="artist">
        <h2><?=htmlspecialchars($artist->name)?></h2>
    </section>
<?php } ?>


<?php function drawArtistList(array $artists) { ?>
    <h2>Artists</h2>
    <input type="text" id="search-artist-input" placeholder="Search...">
    <section id="artists">
        <ul class="flex square">
            <?php foreach ($artists as $artist) { ?>
                <li>
                    <article>
                        <a href="view_artist.php?id=<?=$artist->id?>">
                            <img src="https://picsum.photos/200?artist=<?=$artist->id?>" width="200" height="200">
                            <?=htmlspecialchars($artist->name)?>
                        </a>
                    </article>
                </li>
            <?php } ?>
        </ul>
    </section>

<?php } ?>
