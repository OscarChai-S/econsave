<section class="page-head">
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb">
            <a href="<?= BASE_URL ?>/">Home</a> / <span><?= e($category['name']) ?></span>
        </nav>
        <h1><?= e($category['icon']) ?> <?= e($category['name']) ?></h1>
        <p class="lead"><?= e($category['blurb']) ?></p>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <div class="toolbar">
            <span><?= count($products) ?> product<?= count($products) === 1 ? '' : 's' ?></span>
            <form method="get" class="sorter">
                <label class="sr" for="sort">Sort products</label>
                <select id="sort" name="sort" data-autosubmit>
                    <?php foreach (['new' => 'Newest', 'low' => 'Price: low to high', 'high' => 'Price: high to low', 'name' => 'Name A to Z'] as $key => $label): ?>
                        <option value="<?= $key ?>" <?= $sort === $key ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
                <noscript><button class="btn-small" type="submit">Apply</button></noscript>
            </form>
        </div>
        <?php if (!$products): ?>
            <p class="empty">Nothing here yet. Check back soon.</p>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products as $p): require APP_PATH . '/views/partials/product_card.php'; endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
