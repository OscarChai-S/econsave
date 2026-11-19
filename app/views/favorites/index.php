<section class="page-head">
    <div class="wrap">
        <h1 tabindex="-1" data-favorites-heading>Your favorites</h1>
        <?php require APP_PATH . '/views/partials/shopping_tabs.php'; ?>
        <p class="lead">Keep the products you like here. Add them to your cart when you're ready.</p>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <div class="toolbar">
            <p class="hint" data-favorites-count><?= count($products) ?> <?= count($products) === 1 ? 'favorite' : 'favorites' ?></p>
        </div>
        <div class="box empty-box" data-favorites-empty <?= $products ? 'hidden' : '' ?>>
            <p>No favorites yet. Tap the heart on a product to keep it here.</p>
            <a class="btn" href="<?= BASE_URL ?>/shop">Browse products</a>
        </div>
        <div class="product-grid" data-favorites-grid <?= $products ? '' : 'hidden' ?>>
            <?php foreach ($products as $p): require APP_PATH . '/views/partials/product_card.php'; endforeach; ?>
        </div>
    </div>
</section>
