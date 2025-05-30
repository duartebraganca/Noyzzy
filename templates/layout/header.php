<?php
// Determine current page
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<head>
    <link rel="stylesheet" href="../assets/css/layout/header.css">
    <link rel="stylesheet" href="../assets/css/list_service_modal.css">
</head>
<header>
    <div class="logo">Noyzzy</div>
    <div class="header-right">
        <form class="search-box" method="GET" action="homepage.php">
            <div style="position:relative; max-width:300px;">
                <input type="text" id="username_search" name="username" placeholder="Search for a user" required autocomplete="off">
                <div id="username_suggestions" style="display:none;"></div>
            </div>
            <button type="submit">Search</button>
        </form>
        <?php if (isset($viewData['searchError'])): ?>
            <div class="search-error" style="color:red;font-size:0.8em;margin-top:5px;">
                <?= htmlspecialchars($viewData['searchError']) ?>
            </div>
        <?php endif; ?>
        <div class="actions">
            <?php if ($currentPage === 'profile.php'): ?>
                <a href="homepage.php">Back to Homepage</a>
            <?php else: ?>
                <a href="profile.php">Profile/Login</a>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['user']) && $_SESSION['user']['role'] === 'musician' && $currentPage != 'edit_profile.php'): ?>
                <button type="button" id="listServiceBtn">List a New Service</button>
            <?php endif; ?>
        </div>
    </div>
</header>