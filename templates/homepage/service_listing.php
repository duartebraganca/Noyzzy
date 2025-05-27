<h2 class="section-title">All Services</h2>
<div class="services-container">
    <?php if (!empty($viewData['allServices'])): ?>
        <?php foreach ($viewData['allServices'] as $allServices): ?>
            <?php require __DIR__ . '/../service/service_card.php'; ?>
        <?php endforeach; ?>
    <?php else: ?>
        <p class="no-services">No services available.</p>
    <?php endif; ?>
</div>