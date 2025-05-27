<?php
?>
<header>
    <div class="logo">Noyzzy</div>
    <div class="header-right">
        <form class="search-box" method="GET" action="homepage.php">
            <input type="text" name="username" placeholder="Search for a user" required>
            <button type="submit">Search</button>
        </form>
        <?php if (isset($viewData['searchError'])): ?>
            <div class="search-error" style="color:red;font-size:0.8em;margin-top:5px;">
                <?= htmlspecialchars($viewData['searchError']) ?>
            </div>
        <?php endif; ?>
        <div class="actions">
            <a href="profile.php">Profile/Login</a>
            <?php if (isset($viewData['currentUser']) && $viewData['currentUser']['role'] === 'musician'): ?>
                <button type="button" id="listServiceBtn">List a New Service</button>
            <?php endif; ?>
        </div>
    </div>
</header>