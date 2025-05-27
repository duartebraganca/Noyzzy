<?php
?>
<header>
    <div class="logo">Noyzzy</div>
    <div class="header-right">
        <form class="search-box" method="GET" action="">
            <input type="text" name="username" placeholder="Search for a user" required>
            <button type="submit">Search</button>
        </form>
        <div class="actions">
            <a href="profile.php">Profile/Login</a>
            <?php if ($viewData['currentUser']['role'] === 'musician'): ?>
                <button type="button" id="listServiceBtn">List a New Service</button>
            <?php endif; ?>
        </div>
    </div>
</header>