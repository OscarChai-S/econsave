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
                <?php require APP_PATH . '/views/partials/product_sort.php'; ?>
            </form>
        </div>
        <?php if (!$products): ?>
            <p class="empty">No products matched. Try a different word.</p>
        <?php else: ?>
            <?php render_product_grid($products); ?>
        <?php endif; ?>
    </div>
</section>
