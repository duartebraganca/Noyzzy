<?php
declare(strict_types=1);
?>

<?php function drawRegisterForm() { ?>
    <h2>Register</h2>
    <form action="../actions/action_register.php" method="POST">
        <input type="text" name="first_name" placeholder="First Name">
        <input type="text" name="last_name" placeholder="Last Name">
        <input type="text" name="username" placeholder="Username">
        <input type="password" name="password" placeholder="Password">
        <button type="submit">Register</button>
    </form>
<?php } ?>


<?php function drawProfileForm($customer) { ?>
    <h1>Profile</h1>

    <img src="../images/users/<?=$customer->username?>.jpg">

    <section id="edit-profile">
        <form action="../actions/action_edit_profile.php" method="post" class="flex column" enctype="multipart/form-data">
            <label for="name">First Name</label>
            <input type="text" id="first_name" name="first_name" value="<?=htmlspecialchars($customer->first_name)?>" required>

            <label for="name">Last Name</label>
            <input type="text" id="last_name" name="last_name" value="<?=htmlspecialchars($customer->last_name)?>" required>

            <input type="file" name="photo">

            <button type="submit" class="save-button"><i class="fa-solid fa-floppy-disk"></i> Save</button>
        </form>
    </section>
<?php } ?>
