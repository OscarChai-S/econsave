<section class="page-head">
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb"><a href="<?= BASE_URL ?>/">Home</a> / <span>Shop</span></nav>
        <h1>Shop everything</h1>
    </div>
</section>

<section class="section">
    <div class="wrap shop">

        <form method="get" action="<?= BASE_URL ?>/shop" id="shop-filters" class="shop-filters" aria-label="Product filters" data-live="#shop-results">
            <fieldset class="filter-group shop-categories">
                <legend>Category</legend>
                <label class="choice">
                    <input type="radio" name="category" value="" <?= $slug === '' ? 'checked' : '' ?>>
                    <span>All products</span><span class="count-badge"><?= array_sum(array_column($categories, 'n')) ?></span>
                </label>
                <?php foreach ($categories as $c): ?>
                    <label class="choice">
                        <input type="radio" name="category" value="<?= e($c['slug']) ?>" <?= $slug === $c['slug'] ? 'checked' : '' ?>>
                        <span><?= e($c['name']) ?></span><span class="count-badge"><?= (int)$c['n'] ?></span>
                    </label>
                <?php endforeach; ?>
            </fieldset>

            <details class="shop-options" <?= ($min !== '' || $max !== '' || $inStock || $sort !== 'new') ? 'open' : '' ?>>
                <summary>Filter &amp; sort</summary>
                <fieldset class="filter-group">
                    <legend>Price (RM)</legend>
                    <div class="price-range">
                        <label class="price-field" for="shop-min">
                            <span>Min price</span>
                            <span class="price-input">
                                <span aria-hidden="true">RM</span>
                                <input type="number" id="shop-min" name="min" min="0" step="0.01" inputmode="decimal" placeholder="0.00" aria-describedby="shop-price-error" value="<?= e($min) ?>">
                            </span>
                        </label>
                        <label class="price-field" for="shop-max">
                            <span>Max price</span>
                            <span class="price-input">
                                <span aria-hidden="true">RM</span>
                                <input type="number" id="shop-max" name="max" min="0" step="0.01" inputmode="decimal" placeholder="0.00" aria-describedby="shop-price-error" <?= $priceError !== '' ? 'aria-invalid="true"' : '' ?> value="<?= e($max) ?>">
                            </span>
                        </label>
                    </div>
                    <p id="shop-price-error" class="field-error" role="alert" <?= $priceError === '' ? 'hidden' : '' ?>><?= e($priceError) ?></p>
                </fieldset>

                <label class="choice">
                    <input type="checkbox" name="instock" value="1" <?= $inStock ? 'checked' : '' ?>>
                    <span>In stock only</span>
                </label>

                <div class="filter-group">
                    <label id="shop-sort-label" for="shop-sort">Sort by</label>
                    <select id="shop-sort" name="sort">
                        <?php foreach (['new' => 'Newest first', 'low' => 'Price: low to high', 'high' => 'Price: high to low', 'name' => 'Name A to Z'] as $key => $label): ?>
                            <option value="<?= $key === 'new' ? '' : $key ?>" <?= $sort === $key ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </details>
            <a class="link-btn clear-filters" data-live-link="#shop-results" href="<?= BASE_URL ?>/shop">Clear all filters</a>
            <noscript><button class="btn" type="submit">Apply filters</button></noscript>
        </form>

        <div class="shop-main" id="shop-results" tabindex="-1" aria-label="Product results">
            <p class="shop-top" data-results-summary>
                <strong><?= (int)$total ?></strong> product<?= $total === 1 ? '' : 's' ?>
                <?php if ($category): ?>in <strong><?= e($category['name']) ?></strong><?php endif; ?>
                <?php if ($q !== ''): ?>for “<?= e($q) ?>”<?php endif; ?>
            </p>

            <?php if (!$products): ?>
                <div class="box empty-box">
                    <p><?= $priceError !== '' ? 'Please correct the price range to see matching products.' : 'No products match these filters. Try a different word, or clear the filters.' ?></p>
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

<dialog id="shop-price-dialog" aria-labelledby="shop-price-title" aria-describedby="shop-price-message" <?= $priceError !== '' ? 'data-open' : '' ?>>
    <form method="dialog" class="dialog-form">
        <h2 id="shop-price-title">Check price range</h2>
        <p id="shop-price-message">Max price cannot be lower than Min price.</p>
        <p>This range has not been applied. Increase Max price or lower Min price.</p>
        <button class="btn" type="submit" autofocus>OK</button>
    </form>
</dialog>
