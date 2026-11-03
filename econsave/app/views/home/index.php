<section class="hero">
    <div class="wrap">
        <h1>Groceries that are good for you and the planet.</h1>
        <p class="lead">Browse the whole Econsave shop in one place, or start from a category below.</p>
        <p class="hero-actions">
            <a class="btn" href="<?= BASE_URL ?>/shop">Shop everything</a>
            <a class="btn btn-ghost" href="#categories">Browse by category</a>
        </p>
    </div>
</section>

<section class="explore" id="categories">
    <div class="wrap">
        <div class="stage">
            <!-- Replace this file with your real image (keep the same name, or change the src) -->
            <img class="stage-img" src="<?= BASE_URL ?>/assets/images/shop-placeholder.svg"
                 alt="Illustration of the Econsave shop with category bubbles">

            <?php foreach ($categories as $i => $c): ?>
                <a class="bubble"
                   href="<?= BASE_URL ?>/shop?category=<?= e(rawurlencode($c['slug'])) ?>"
                   style="top: <?= (int)$c['top'] ?>%; left: <?= (int)$c['left'] ?>%; --i: <?= $i ?>;">
                    <span class="bubble-icon" aria-hidden="true"><?= e($c['icon']) ?></span>
                    <span class="bubble-label"><?= e($c['name']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php if ($arrivals): ?>
<section class="section arrivals">
    <div class="wrap">
        <div class="section-head">
            <h2>New arrivals</h2>
            <a class="link-btn" href="<?= BASE_URL ?>/shop">See everything ›</a>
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
