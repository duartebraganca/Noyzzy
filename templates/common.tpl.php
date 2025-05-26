<?php
declare(strict_types=1);

function drawHeader(string $title): void {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= htmlspecialchars($title) ?> - Music Platform</title>
        <link rel="stylesheet" href="/css/main.css">
        <?php if (isset($page_css)): ?>
            <?php foreach ($page_css as $css): ?>
                <link rel="stylesheet" href="/<?= $css ?>">
            <?php endforeach; ?>
        <?php endif; ?>
    </head>
    <body>
        <header>
            <nav>
                <div class="nav-container">
                    <a href="/" class="logo">Music Platform</a>
                    <div class="nav-links">
                        <?php if (Session::getInstance()->isLoggedIn()): ?>
                            <a href="/pages/profile.php">Profile</a>
                            <a href="/pages/logout.php">Logout</a>
                        <?php else: ?>
                            <a href="/pages/login.php">Login</a>
                            <a href="/pages/register.php">Register</a>
                        <?php endif; ?>
                    </div>
                </div>
            </nav>
        </header>
        <main>
    <?php
}

function drawFooter(): void {
    ?>
        </main>
        <footer>
            <p>&copy; <?= date('Y') ?> Music Platform. All rights reserved.</p>
        </footer>
        <?php if (isset($page_js)): ?>
            <?php foreach ($page_js as $js): ?>
                <script src="/<?= $js ?>"></script>
            <?php endforeach; ?>
        <?php endif; ?>
    </body>
    </html>
    <?php
}

function drawError(string $message): void {
    ?>
    <div class="error-message">
        <?= htmlspecialchars($message) ?>
    </div>
    <?php
}

function drawSuccess(string $message): void {
    ?>
    <div class="success-message">
        <?= htmlspecialchars($message) ?>
    </div>
    <?php
} 