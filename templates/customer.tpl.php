<?php
declare(strict_types=1);

function drawLoginForm(): void {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <link rel="stylesheet" href="../css/login_reg.css">
        <title>Login</title>
    </head>
    <body>
    <div class="container">
        <div class="left-panel">
            <img src="../uploads/rock_on.png" alt="Rock On Image">
        </div>
        <div class="right-panel">
            <h2>Welcome Back!</h2>
            <?php if (!empty($error)) echo "<p class='error'>$error</p>"; ?>
            <form method="POST" action="">
                <input type="text" name="username" placeholder="Enter your Username" required>
                <input type="password" name="password" placeholder="Enter your Password" required>
                <button type="submit">Login</button>
            </form>
            <p>Don't have an account? <a href="register.php">Register here</a></p>
        </div>
    </div>
    </body>
    </html>
    <?php
}

function drawRegisterForm(): void {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <link rel="stylesheet" href="../css/login_reg.css">
        <title>Register</title>
    </head>
    <body>
    <div class="container">
        <div class="left-panel">
            <img src="../uploads/rock_on.png" alt="Rock On Image">
        </div>
        <div class="right-panel">
            <h2>Get Groovy!</h2>
            <form method="POST" action="register.php">
                <input type="text" name="name" placeholder="Enter your Full Name" required>
                <input type="text" name="username" placeholder="Enter your Username" required>
                <input type="email" name="email" placeholder="Enter your Email" required>
                <input type="password" name="password" placeholder="Enter your Password" required>
                <select name="role" required>
                    <option value="">Select Role</option>
                    <option value="client">Client</option>
                    <option value="musician">Musician</option>
                    <option value="admin">Admin</option>
                </select>
                <button type="submit">Create Account</button>
            </form>
            <p>Already registered? <a href="login.php">Login here</a></p>
        </div>
    </div>
    </body>
    </html>
    <?php
}

function drawEditProfileForm(array $user, ?array $musicianProfile = null): void {
    ?>
    <div class="form-container">
        <h1>Edit Profile</h1>
        <form action="/pages/edit_profile.php" method="POST" enctype="multipart/form-data" class="edit-profile-form">
            <div class="form-section">
                <h2>Basic Information</h2>
                <div class="form-group">
                    <label for="name">Name:</label>
                    <input type="text" id="name" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="username">Username:</label>
                    <input type="text" id="username" name="username" value="<?= htmlspecialchars($user['username']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="password">New Password (leave blank to keep current password):</label>
                    <input type="password" id="password" name="password">
                </div>

                <div class="form-group">
                    <label for="profile_picture">Profile Picture:</label>
                    <input type="file" id="profile_picture" name="profile_picture" accept="image/jpeg, image/png, image/gif">
                    <?php if (!empty($user['profile_picture'])): ?>
                        <div class="current-picture">
                            <p>Current Profile Picture:</p>
                            <img src="/uploads/profile_pictures/<?= htmlspecialchars($user['profile_picture']) ?>" 
                                 alt="Profile Picture" class="profile-preview">
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($user['role'] === 'musician' && $musicianProfile): ?>
                <div class="form-section">
                    <h2>Musician Profile</h2>
                    <div class="form-group">
                        <label for="bio">Bio:</label>
                        <textarea id="bio" name="bio" rows="4"><?= htmlspecialchars($musicianProfile['bio'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="location">Location:</label>
                        <input type="text" id="location" name="location" 
                               value="<?= htmlspecialchars($musicianProfile['location'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label>Genres:</label>
                        <div class="checkbox-group">
                            <?php foreach ($allGenres as $genre): ?>
                                <div class="checkbox-item">
                                    <input type="checkbox" id="genre_<?= $genre['id'] ?>" name="genres[]" 
                                           value="<?= htmlspecialchars($genre['name']) ?>"
                                           <?= in_array($genre['name'], $currentGenres) ? 'checked' : '' ?>>
                                    <label for="genre_<?= $genre['id'] ?>"><?= htmlspecialchars($genre['name']) ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="instruments">Instruments (comma-separated):</label>
                        <input type="text" id="instruments" name="instruments" 
                               value="<?= htmlspecialchars(is_array($currentInstruments) ? implode(', ', $currentInstruments) : '') ?>"
                               placeholder="e.g., Guitar, Piano, Drums">
                    </div>
                </div>
            <?php endif; ?>

            <div class="form-actions">
                <button type="submit" class="primary-btn">Save Changes</button>
                <a href="/pages/profile.php" class="secondary-btn">Cancel</a>
            </div>
        </form>
    </div>
    <?php
} 