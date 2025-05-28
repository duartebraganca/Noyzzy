<div class="service-card">
    <h3>
        <a href="service.php?id=<?= htmlspecialchars($service['id']) ?>">
            <?= htmlspecialchars($service['title']) ?>
        </a>
    </h3>
    <p class="service-description">
        <?= htmlspecialchars($service['description']) ?>
    </p>
    <div class="service-meta">
        <span class="genre"><?= htmlspecialchars($service['genre_name']) ?></span>
        <span class="price">€<?= htmlspecialchars($service['price_per_hour']) ?>/hour</span>
    </div>

    <?php if ($activeTab === 'purchased'): ?>
        <div class="purchase-details">
            <p>
                <span class="detail-label">Purchased:</span>
                <?= date('M j, Y', strtotime($service['purchase_date'])) ?>
                                    </p>
                                    <p><span class="detail-label">Event Date:</span> <?= date('M j, Y', strtotime($service['event_date'])) ?></p>
                                </div>
                            <?php endif; ?>
                        </div>