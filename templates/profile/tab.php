<div class="tab-navigation">
    <?php if ($user['role'] === 'musician'): ?>
        <a href="?id=<?= $profileUserId ?>&tab=ongoing" class="tab<?= $activeTab === 'ongoing' ? ' active' : '' ?>">
            Available Services
        </a>
        <a href="?id=<?= $profileUserId ?>&tab=finished" class="tab<?= $activeTab === 'finished' ? ' active' : '' ?>">
            Archived Services
        </a>
        <a href="?id=<?= $profileUserId ?>&tab=purchased" class="tab<?= $activeTab === 'purchased' ? ' active' : '' ?>">
            Purchased 
        </a>
    <?php else: ?>
        <a href="?id=<?= $profileUserId ?>&tab=purchased" class="tab active">
            Purchased 
        </a>
    <?php endif; ?>
</div>