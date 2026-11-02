<section class="hero">
    <div class="wrap">
        <h1>Groceries that are good for you and the planet.</h1>
        <p class="lead">Browse Econsave's shelves online. Tap a bubble below to jump straight into a category.</p>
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
                   href="<?= BASE_URL ?>/category/view/<?= htmlspecialchars($c['slug']) ?>"
                   style="top: <?= (int)$c['top'] ?>%; left: <?= (int)$c['left'] ?>%; --i: <?= $i ?>;">
                    <span class="bubble-icon" aria-hidden="true"><?= e($c['icon']) ?></span>
                    <span class="bubble-label"><?= htmlspecialchars($c['name']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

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
