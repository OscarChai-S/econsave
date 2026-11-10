<section class="section"><div class="wrap console">
    <?php $panel = 'admin'; $here = 'customer_reviews'; require APP_PATH . '/views/partials/panel_nav.php'; ?>
    <div class="console-main">
        <h1>Customer reviews</h1>
        <p>Moderate feedback from delivered purchases. Listing approval is handled separately in the staff centre.</p>
        <?php if (!$reviews): ?><p>No customer reviews on this page.</p><?php endif; ?>
        <?php foreach ($reviews as $review): ?>
            <article class="box">
                <h2><?= e($review['product_name']) ?> · <?= (int)$review['rating'] ?> / 5</h2>
                <p><?= e($review['customer_name']) ?> · <?= e($review['status']) ?></p>
                <p><?= nl2br(e($review['body'])) ?></p>
                <?php if ($review['moderation_note']): ?><p class="hint">Previous decision: <?= e($review['moderation_note']) ?></p><?php endif; ?>
                <form method="post" action="<?= BASE_URL ?>/admin/customer_review_moderate">
                    <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="id" value="<?= (int)$review['id'] ?>">
                    <div class="field"><label for="review-status-<?= (int)$review['id'] ?>">Visibility</label><select name="status" id="review-status-<?= (int)$review['id'] ?>">
                        <option value="visible" <?= $review['status'] === 'visible' ? 'selected' : '' ?>>Visible</option>
                        <option value="hidden" <?= $review['status'] === 'hidden' ? 'selected' : '' ?>>Hidden</option>
                    </select></div>
                    <div class="field"><label for="review-note-<?= (int)$review['id'] ?>">Reason (shown to the customer)</label><input name="note" id="review-note-<?= (int)$review['id'] ?>" required minlength="3" maxlength="200"></div>
                    <button type="submit" class="btn">Save moderation decision</button>
                </form>
            </article>
        <?php endforeach; ?>
        <nav class="row" aria-label="Moderation pages">
            <?php if ($page > 1): ?><a href="?page=<?= $page - 1 ?>">Previous</a><?php endif; ?>
            <?php if (count($reviews) === 50): ?><a href="?page=<?= $page + 1 ?>">Next</a><?php endif; ?>
        </nav>
    </div>
</div></section>
