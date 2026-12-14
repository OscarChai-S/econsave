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
                <?php require APP_PATH . '/views/partials/product_sort.php'; ?>
            </form>
        </div>
        <?php if (!$products): ?>
            <p class="empty">Nothing here yet. Check back soon.</p>
        <?php else: ?>
            <?php render_product_grid($products); ?>
        <?php endif; ?>
    </div>
</section>
