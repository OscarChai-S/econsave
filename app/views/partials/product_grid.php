<div class="product-grid"<?php if ($favorites): ?> data-favorites-grid <?= $products ? '' : 'hidden' ?><?php endif; ?>>
    <?php foreach ($products as $p): require APP_PATH . '/views/partials/product_card.php'; endforeach; ?>
</div>
