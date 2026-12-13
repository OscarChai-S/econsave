<section class="page-head">
    <div class="wrap">
        <h1 tabindex="-1" data-favorites-heading>Your favorites</h1>
        <p class="lead" data-favorites-count><?= $products ? count($products) . (count($products) === 1 ? ' favorite' : ' favorites') : '' ?></p>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <div class="shopping-empty" data-favorites-empty <?= $products ? 'hidden' : '' ?>>
            <div>
                <h2>No favorites yet</h2>
                <p>Tap the heart on a product to save it here.</p>
                <a class="btn" href="<?= BASE_URL ?>/shop">Browse products <span aria-hidden="true">→</span></a>
            </div>
            <?php require APP_PATH . '/views/partials/category_links.php'; ?>
        </div>
        <div class="product-grid" data-favorites-grid <?= $products ? '' : 'hidden' ?>>
            <?php foreach ($products as $p): require APP_PATH . '/views/partials/product_card.php'; endforeach; ?>
        </div>
    </div>
</section>
