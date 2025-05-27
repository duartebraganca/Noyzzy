<div class="hero-section">
    <div class="hero-left-content">
        <div class="hero-left">
            <h1>Spin your sound,<br>book your vibe.</h1>
            <h3>Noyzyy connects you with talented performers at a moment's notice</h3>
            
            <?php if (isset($_SESSION['user']) && $_SESSION['user']['role'] === 'musician'): ?>
                <button type="button" id="listServiceBtn" class="list-service-button">List a New Service</button>
            <?php endif; ?>
            
            <?php require_once __DIR__ . '/search_form.php'; ?>
        </div>
    </div>
    <div class="hero-right">
        <img src="/uploads/band.png" alt="Rock On" style="max-width:600px; max-height:600px;">
    </div>
</div>

<?php if (isset($viewData['success'])): ?>
    <?php if ($viewData['success'] === 'service_created'): ?>
        <p class="success-message">Service successfully created!</p>
    <?php elseif ($viewData['success'] === 'payment_successful'): ?>
        <p class="success-message">Payment successful! The service has been added to your profile.</p>
    <?php endif; ?>
<?php endif; ?>

<?php if (isset($viewData['error'])): ?>
    <p class="error-message"><?= $viewData['error'] ?></p>
<?php endif; ?>