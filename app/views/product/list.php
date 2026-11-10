<section class="page-head">
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb"><a href="<?= BASE_URL ?>/">Home</a> / <span>All products</span></nav>
        <h1>All products</h1>
        <form method="get" action="<?= BASE_URL ?>/product" class="search" role="search">
            <label class="sr" for="q">Search products</label>
            <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Search for a product">
            <button class="btn" type="submit">Search</button>
        </form>
    </div>
</section>
<section class="section">
    <div class="wrap">
        <div class="toolbar">
            <span><?= count($products) ?> product<?= count($products) === 1 ? '' : 's' ?><?= $q !== '' ? ' for "' . e($q) . '"' : '' ?></span>
            <form method="get" action="<?= BASE_URL ?>/product" class="sorter">
                <input type="hidden" name="q" value="<?= e($q) ?>">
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
            <p class="empty">No products matched. Try a different word.</p>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products as $p): require APP_PATH . '/views/partials/product_card.php'; endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
