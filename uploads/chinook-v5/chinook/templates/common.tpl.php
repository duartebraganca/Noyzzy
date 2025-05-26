<?php 
declare(strict_types=1);

require_once(__DIR__ . '/../includes/session.php');
?>

<?php function drawHeader($title) { ?>
    <!DOCTYPE html>
<html>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Music Shop :: <?=$title?></title>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" integrity="sha512-Evv84Mr4kqVGRNSgIGL/F/aIDqQb7xQ2vcrdIwxfjThSH8CSR7PBEakCr51Ck+w+/U6swU2Im1vVX0SVk9ABhg==" crossorigin="anonymous" referrerpolicy="no-referrer" />
        <link rel="stylesheet" href="../css/style.css">
        <script src="../javascript/script.js" defer></script>
    </head>
    <body>
        <header>
            <h1><a href="/">Music Shop</a></h1>
            <?php if (Session::getInstance()->getUser()) drawLogoutForm(); else drawLoginForm(); ?>
        </header>
        <main>
<?php } ?>

<?php function drawLoginForm() { ?>
    <form action="../actions/action_login.php" method="post" class="login">
        <input type="text" name="username" placeholder="username">
        <input type="password" name="password" placeholder="password">
        <a href="../pages/form_register.php">Register</a>
        <button type="submit">Login</button>
    </form>
<?php } ?>

<?php function drawLogoutForm() { ?>
    <form action="../actions/action_logout.php" method="post" class="login">
        <a href="profile.php"><?=htmlspecialchars(Session::getInstance()->getUser()['FirstName'])?></a>
        <button type="submit">Logout</button>
    </form>
<?php } ?>

<?php function drawFooter() { ?>
        </main>
    </body>
</html>
<?php } ?>
