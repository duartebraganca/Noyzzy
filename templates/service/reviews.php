<div class="reviews-section">
    <h2 class="section-title">Reviews</h2>
    <?php if ($reviews): ?>
        <ul class="reviews-list">
            <?php foreach ($reviews as $review): ?>
                <li class="review-item">
                    <div class="review-header">
                        <a href="profile.php?id=<?= htmlspecialchars($review['client_id']) ?>" class="user-link">
                            <?= htmlspecialchars($review['name'] ?? 'Unknown') ?> (<?= htmlspecialchars($review['username'] ?? '') ?>)
                        </a>
                        <div class="rating">
                            <?php for($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star <?= $i <= $review['rating'] ? 'filled' : '' ?>"></i>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <p class="review-content"><?= htmlspecialchars($review['comment']) ?></p>
                    <p class="review-date"><time><?= htmlspecialchars($review['created_at']) ?></time></p>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p class="empty-message">No reviews yet.</p>
    <?php endif; ?>
    
    <!-- Review Form -->
    <?php if (isset($_SESSION['user']) && $canReview): ?>
        <div class="review-form-container">
            <h3><?= $userReview ? 'Edit Your Review' : 'Write a Review' ?></h3>
            <?php if (!empty($reviewError)): ?>
                <p class="error-message"><?= htmlspecialchars($reviewError) ?></p>
            <?php endif; ?>
            
            <form method="POST" action="" class="review-form">
                <div class="form-group">
                    <label for="rating">Rating:</label>
                    <div class="rating-input">
                        <?php for($i = 1; $i <= 5; $i++): ?>
                            <input type="radio" name="rating" id="rating-<?= $i ?>" value="<?= $i ?>" 
                                <?= (isset($userReview['rating']) && $userReview['rating'] == $i) ? 'checked' : '' ?> required>
                            <label for="rating-<?= $i ?>"><i class="fas fa-star"></i></label>
                        <?php endfor; ?>
                    </div>
                </div>
                <div class="form-group">
                    <label for="comment">Comment:</label>
                    <textarea name="comment" id="comment" rows="3" required><?= htmlspecialchars($userReview['comment'] ?? '') ?></textarea>
                </div>
                <button type="submit" name="submit_review" class="btn btn-primary">
                    <?= $userReview ? 'Update Review' : 'Submit Review' ?>
                </button>
            </form>
        </div>
    <?php endif; ?>
</div>