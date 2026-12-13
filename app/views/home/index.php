<section class="wrap home-hero" id="home" aria-labelledby="home-title">
    <div class="home-intro">
        <h1 id="home-title">Your everyday groceries</h1>
        <p>From fresh produce to cupboard essentials.</p>
        <a class="btn" href="<?= BASE_URL ?>/shop">Shop everything <span aria-hidden="true">→</span></a>
    </div>
    <img src="<?= BASE_URL ?>/assets/images/fresh-groceries.webp" width="1280" height="853" alt="" fetchpriority="high">
</section>

<?php if ($categories): ?>
<section class="wrap explore" id="categories" aria-labelledby="categories-title">
    <h2 id="categories-title">Shop by category</h2>
    <?php require APP_PATH . '/views/partials/category_links.php'; ?>
    <details class="category-map">
        <summary>Shop map</summary>
        <div class="stage">
            <img class="stage-img" src="<?= BASE_URL ?>/assets/images/shop-placeholder.svg"
                 alt="" loading="lazy">
            <?php foreach ($categories as $c): ?>
                <a class="bubble"
                   href="<?= BASE_URL ?>/shop?category=<?= e(rawurlencode($c['slug'])) ?>"
                   style="top: <?= (int)$c['top'] ?>%; left: <?= (int)$c['left'] ?>%;">
                    <span class="bubble-icon" aria-hidden="true"><?= e($c['icon']) ?></span>
                    <span class="bubble-label"><?= e($c['name']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </details>
</section>
<?php endif; ?>

<?php if ($arrivals): ?>
<section class="section arrivals">
    <div class="wrap">
        <div class="section-head">
            <h2>New arrivals</h2>
            <a class="link-btn" href="<?= BASE_URL ?>/shop">View all products <span aria-hidden="true">→</span></a>
        </div>
        <div class="product-grid">
            <?php foreach ($arrivals as $p): require APP_PATH . '/views/partials/product_card.php'; endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="promises">
    <div class="wrap grid">
        <div>
            <h2>Picked fresh</h2>
            <p>Produce and daily essentials, checked before they reach your basket.</p>
        </div>
        <div>
            <h2>Less plastic</h2>
            <p>Look out for items with reduced or recyclable packaging.</p>
        </div>
        <div>
            <h2>Fair prices</h2>
            <p>Everyday value on the things your household uses every week.</p>
        </div>
    </div>
</section>
