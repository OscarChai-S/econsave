<section class="customer-reviews" id="customer-reviews" aria-labelledby="customer-review-heading">
    <h2 id="customer-review-heading">Customer ratings and reviews</h2>
    <p><?= (int)$product['rating_count'] > 0 ? e(number_format((float)$product['rating_average'], 1)) . ' / 5 from ' . (int)$product['rating_count'] . ' verified purchase reviews' : 'No customer reviews yet.' ?></p>
    <?php foreach ($customerReviews as $review): ?>
        <article class="customer-review">
            <h3><?= (int)$review['rating'] ?> / 5 · <?= e($review['customer_name']) ?></h3>
            <p class="hint">Verified delivered purchase · <?= e(fmt_date($review['created_at'])) ?></p>
            <p><?= nl2br(e($review['body'])) ?></p>
        </article>
    <?php endforeach; ?>
    <?php if ($reviewPage > 1 || (int)$product['rating_count'] > $reviewPage * 20): ?>
        <nav class="row" aria-label="Customer review pages">
            <?php if ($reviewPage > 1): ?><a href="?review_page=<?= $reviewPage - 1 ?>#customer-reviews">Previous reviews</a><?php endif; ?>
            <?php if ((int)$product['rating_count'] > $reviewPage * 20): ?><a href="?review_page=<?= $reviewPage + 1 ?>#customer-reviews">More reviews</a><?php endif; ?>
        </nav>
    <?php endif; ?>
    <?php if ($reviewEligible || $ownReview): ?>
        <?php $reviewValue = $reviewDraft ?: ($ownReview ?: ['rating' => 5, 'body' => '']); ?>
        <form method="post" action="<?= BASE_URL ?>/reviews/save" class="form-card">
            <h3><?= $ownReview ? 'Edit your customer review' : 'Review your delivered purchase' ?></h3>
            <?php if ($ownReview && $ownReview['status'] === 'hidden'): ?><p class="hint">Your review is hidden. <?= e($ownReview['moderation_note']) ?> Editing does not restore visibility.</p><?php endif; ?>
            <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
            <div class="field"><label for="customer-rating">Rating</label><select id="customer-rating" name="rating" required>
                <?php for ($rating = 5; $rating >= 1; $rating--): ?><option value="<?= $rating ?>" <?= (int)$reviewValue['rating'] === $rating ? 'selected' : '' ?>><?= $rating ?> / 5</option><?php endfor; ?>
            </select></div>
            <div class="field"><label for="customer-review-body">Your experience with this product</label><textarea id="customer-review-body" name="body" rows="4" minlength="3" maxlength="2000" required><?= e($reviewValue['body']) ?></textarea></div>
            <p class="hint">One review per customer and product. Only delivered purchases qualify. Email verification is required to submit.</p>
            <button class="btn" type="submit">Save customer review</button>
        </form>
        <?php if ($ownReview): ?>
            <form method="post" action="<?= BASE_URL ?>/reviews/withdraw">
                <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                <button class="btn btn-ghost" type="submit">Withdraw my review</button>
            </form>
        <?php endif; ?>
    <?php elseif (($_SESSION['user']['role'] ?? '') === 'customer'): ?>
        <p class="hint">Reviews are available after your purchase of this product is delivered.</p>
    <?php elseif (empty($_SESSION['user'])): ?>
        <p><a href="<?= BASE_URL ?>/auth/login">Log in</a> to review a delivered purchase.</p>
    <?php endif; ?>
</section>
