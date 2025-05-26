<?php
declare(strict_types=1);

require_once(__DIR__ . '/../database/track.class.php');
function formatMilliseconds($milliseconds) {
    $seconds = floor($milliseconds / 1000);
    $minutes = floor($seconds / 60);
    $remainingSeconds = $seconds % 60;

    return sprintf("%02d:%02d", $minutes, $remainingSeconds);
}
?>

<?php function drawTrackList(array $tracks) { ?>
    <section id="tracks">
        <ul class="flex column numbered">
            <?php foreach ($tracks as $track) { ?>
                <li>
                    <article class="track">
                        <h3 class="name"><?=htmlspecialchars($track->name)?></h3>
                        <p class="composer"><?=htmlspecialchars($track->composer)?></p>
                        <p class="duration"><?=formatMilliseconds($track->duration)?></p>
                        <p class="price"><?=$track->price?>€</p>
                        <?php if (Session::getInstance()->getUser()['FirstName']) { ?>
                            <p class="edit"><a href="edit_track.php?id=<?=$track->id?>"><i class="fa-solid fa-pen"></i></a></p>
                        <?php } ?>
                    </article>
                </li>
            <?php } ?>
        </ul>
    </section>
<?php } ?>

<?php function drawEditTrack(Track $track) { ?>
    <h2>Edit Track</h2>
    <section id="edit-track">
        <form action="../actions/action_edit_track.php" method="post" class="flex column">
            <input type="hidden" name="id" value="<?=$track->id?>">
            
            <label for="name">Name</label>
            <input type="text" id="name" name="name" value="<?=htmlspecialchars($track->name)?>" required>

            <label for="composer">Compositors</label>
            <input type="text" id="composer" name="composer" value="<?=htmlspecialchars($track->composer)?>" required>

            <label for="duration">Duration</label>
            <input type="number" id="duration" name="duration" value="<?=$track->duration?>" min="0" required>

            <label for="price">Price</label>
            <input type="number" id="price" name="price" step="0.01" value="<?=$track->price?>" min="0" required>

            <button type="submit" class="save-button"><i class="fa-solid fa-floppy-disk"></i> Save</button>
        </form>
    </section>
<?php } ?>