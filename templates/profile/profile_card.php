<div class="profile-card">
    <img src="/uploads/profile_pictures/<?= htmlspecialchars($user['profile_picture']) ?>"
         onerror="this.onerror=null; this.src='<?= htmlspecialchars($user['profile_picture']) ?>'"
         alt="Profile Picture" class="profile-picture">

    <div class="profile-info">
        <h2><?= htmlspecialchars($user['name']) ?></h2>
        <p class="username">@<?= htmlspecialchars($user['username']) ?></p>

        <?php if ($_SESSION['user']['role'] === 'admin' && $user['role'] !== 'admin'): ?>
            <form method="POST" action="" class="profile-action">
                <button type="submit" name="promote_to_admin" class="btn btn-admin">Promote to Admin</button>
            </form>
        <?php endif; ?>

        <?php if ($user['role'] === 'client' && $profileUserId === $_SESSION['user']['id']): ?>
            <form method="POST" action="profile.php" class="profile-action">
                <button type="submit" name="become_musician" class="btn btn-musician">Become a Musician</button>
            </form>
        <?php endif; ?>

        <div class="profile-details">
            <p><span class="detail-label">Email:</span> <?= htmlspecialchars($user['email']) ?></p>
            <p><span class="detail-label">Member since:</span> <?= date('F Y', strtotime($user['created_at'])) ?></p>
            <p><span class="detail-label">Role:</span> <span class="role-badge"><?= htmlspecialchars($user['role']) ?></span></p>

            <?php if ($user['role'] === 'musician'): ?>
                <p><span class="detail-label">Rating:</span>
                    <?php if ($user['rating'] > 0): ?>
                        <span class="rating"><?= number_format($user['rating'], 1) ?>/5.0</span>
                    <?php else: ?>
                        <span class="rating">No ratings yet</span>
                    <?php endif; ?>
                </p>
            <?php endif; ?>
        </div>

        <?php if ($musicianProfile): ?>
            <div class="musician-details">
                <h3>About</h3>
                <p class="bio"><?= htmlspecialchars($musicianProfile['bio']) ?></p>

                <p><span class="detail-label">Location:</span> <?= htmlspecialchars($musicianProfile['location']) ?></p>

                <p><span class="detail-label">Genres:</span>
                    <?php
                    $genres = json_decode($musicianProfile['genres'], true);
                    echo $genres ? htmlspecialchars(implode(', ', $genres)) : '—';
                    ?>
                </p>

                <p><span class="detail-label">Instruments:</span>
                    <?php
                    $instruments = json_decode($musicianProfile['instruments'], true);
                    echo $instruments ? htmlspecialchars(implode(', ', $instruments)) : '—';
                    ?>
                </p>
            </div>
        <?php endif; ?>

        <div class="profile-actions">
            <?php if ($_SESSION['user']['id'] != $user['id']): ?>
                <a href="chat.php?user_id=<?= htmlspecialchars($user['id']) ?>" class="btn btn-chat">Send Message</a>
            <?php endif; ?>

            <?php if ($userId == $_SESSION['user']['id']): ?>
                <a href="edit_profile.php" class="btn btn-edit">Edit Profile</a>
            <?php endif; ?>

            <a href="logout.php" class="btn btn-logout">Logout</a>
        </div>
    </div>
</div>