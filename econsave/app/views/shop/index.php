<section class="page-head">
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb"><a href="<?= BASE_URL ?>/">Home</a> / <span>Shop</span></nav>
        <h1>Shop everything</h1>
        <p class="lead">Look through the whole shop, search for something, or narrow it down with the filters.</p>
    </div>
</section>

<section class="section">
    <div class="wrap shop">

        <form method="get" action="<?= BASE_URL ?>/shop" class="shop-filters" role="search" data-live="#shop-results">
            <div class="filter-group">
                <label for="shop-q">Search</label>
                <input type="search" id="shop-q" name="q" value="<?= e($q) ?>" placeholder="e.g. milk, bananas" autocomplete="off">
            </div>

            <fieldset class="filter-group">
                <legend>Category</legend>
                <label class="choice">
                    <input type="radio" name="category" value="" <?= $slug === '' ? 'checked' : '' ?>>
                    <span>All products</span><span class="count-badge"><?= array_sum(array_column($categories, 'n')) ?></span>
                </label>
                <?php foreach ($categories as $c): ?>
                    <label class="choice">
                        <input type="radio" name="category" value="<?= e($c['slug']) ?>" <?= $slug === $c['slug'] ? 'checked' : '' ?>>
                        <span><?= e($c['icon']) ?> <?= e($c['name']) ?></span><span class="count-badge"><?= (int)$c['n'] ?></span>
                    </label>
                <?php endforeach; ?>
            </fieldset>

            <fieldset class="filter-group">
                <legend>Price (RM)</legend>
                <div class="price-range">
                    <label class="sr" for="shop-min">Lowest price</label>
                    <input type="number" id="shop-min" name="min" min="0" step="1" placeholder="Min" value="<?= e($min) ?>">
                    <span aria-hidden="true">to</span>
                    <label class="sr" for="shop-max">Highest price</label>
                    <input type="number" id="shop-max" name="max" min="0" step="1" placeholder="Max" value="<?= e($max) ?>">
                </div>
            </fieldset>

            <label class="choice">
                <input type="checkbox" name="instock" value="1" <?= $inStock ? 'checked' : '' ?>>
                <span>In stock only</span>
            </label>

            <div class="filter-group">
                <label for="shop-sort">Sort by</label>
                <select id="shop-sort" name="sort">
                    <?php foreach (['new' => 'Newest first', 'low' => 'Price: low to high', 'high' => 'Price: high to low', 'name' => 'Name A to Z'] as $key => $label): ?>
                        <option value="<?= $key === 'new' ? '' : $key ?>" <?= $sort === $key ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <noscript><button class="btn" type="submit">Apply filters</button></noscript>
            <a class="link-btn clear-filters" href="<?= BASE_URL ?>/shop">Clear all filters</a>
        </form>

        <div class="shop-main" id="shop-results">
            <p class="shop-top">
                <strong><?= (int)$total ?></strong> product<?= $total === 1 ? '' : 's' ?>
                <?php if ($category): ?>in <strong><?= e($category['name']) ?></strong><?php endif; ?>
                <?php if ($q !== ''): ?>for “<?= e($q) ?>”<?php endif; ?>
            </p>

            <?php if (!$products): ?>
                <div class="box empty-box">
                    <p>No products match these filters. Try a different word, or clear the filters.</p>
                    <a class="btn" href="<?= BASE_URL ?>/shop">Clear filters</a>
                </div>
            <?php else: ?>
                <div class="product-grid">
                    <?php foreach ($products as $p): require APP_PATH . '/views/partials/product_card.php'; endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($pages > 1): ?>
                <nav class="pagination" aria-label="Pages">
                    <?php if ($page > 1): ?>
                        <a data-live-link="#shop-results" data-scroll href="<?= BASE_URL ?>/shop?<?= e(http_build_query($query + ['page' => $page - 1])) ?>">‹ Previous</a>
                    <?php endif; ?>
                    <?php for ($n = 1; $n <= $pages; $n++): ?>
                        <a class="<?= $n === $page ? 'on' : '' ?>" <?= $n === $page ? 'aria-current="page"' : '' ?> data-live-link="#shop-results" data-scroll
                           href="<?= BASE_URL ?>/shop?<?= e(http_build_query($query + ['page' => $n])) ?>"><?= $n ?></a>
                    <?php endfor; ?>
                    <?php if ($page < $pages): ?>
                        <a data-live-link="#shop-results" data-scroll href="<?= BASE_URL ?>/shop?<?= e(http_build_query($query + ['page' => $page + 1])) ?>">Next ›</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>
    </div>
</section>
