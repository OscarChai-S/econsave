<section class="page-head">
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb">
            <a href="<?= BASE_URL ?>/">Home</a> /
            <a href="<?= BASE_URL ?>/shop?category=<?= e(rawurlencode($product['category_slug'])) ?>"><?= e($product['category_name']) ?></a> /
            <span><?= e($product['name']) ?></span>
        </nav>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <div class="detail">
            <div class="product-gallery">
                <div class="detail-img" data-gallery-main><?= product_visual($product) ?></div>
                <?php if (count($images) > 1): ?>
                    <div class="gallery-thumbnails" aria-label="Product photos">
                    <?php foreach ($images as $position => $photo): ?>
                        <a href="<?= BASE_URL ?>/uploads/products/<?= e(rawurlencode(basename($photo['filename']))) ?>" data-gallery-photo aria-label="View product photo <?= $position + 1 ?>" <?= $position === 0 ? 'aria-current="true"' : '' ?>>
                            <img src="<?= BASE_URL ?>/uploads/products/<?= e(rawurlencode(basename($photo['filename']))) ?>" alt="<?= e($product['name']) ?>, photo <?= $position + 1 ?>" width="96" height="72" loading="lazy">
                        </a>
                    <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <div>
                <div class="detail-heading">
                    <h1><?= e($product['name']) ?></h1>
                    <?php if (can_buy($_SESSION['user']['role'] ?? 'customer')): ?>
                        <?php $favoriteProduct = $product; require APP_PATH . '/views/partials/favorite_form.php'; ?>
                    <?php endif; ?>
                </div>
                <p class="price"><?= money($product['price']) ?> <small><?= e($product['unit']) ?></small></p>
                <p class="seller">Sold by <strong><?= e($product['vendor_store'] ?: 'Econsave') ?></strong></p>
                <p><a href="#customer-reviews"><?= (int)$product['rating_count'] ? e(number_format((float)$product['rating_average'], 1)) . ' / 5 · ' . (int)$product['rating_count'] . ' customer reviews' : 'Customer reviews' ?></a></p>
                <?php if ($product['description'] !== ''): ?><p><?= nl2br(e($product['description'])) ?></p><?php endif; ?>

                <?php if (!can_buy($_SESSION['user']['role'] ?? 'customer')): ?>
                    <p class="hint">Purchasing is available to customer accounts.</p>
                <?php elseif ((int)$product['stock'] < 1): ?>
                    <p class="few">Out of stock for now.</p>
                <?php else: ?>
                    <p class="<?= (int)$product['stock'] <= 5 ? 'few' : 'instock' ?>"><?= (int)$product['stock'] <= 5 ? 'Only ' . (int)$product['stock'] . ' left' : 'In stock' ?></p>
                    <form method="post" action="<?= BASE_URL ?>/cart/add" class="row" data-cart-add>
                        <input type="hidden" name="csrf" value="<?= $csrf ?>">
                        <input type="hidden" name="back" value="<?= e(current_path()) ?>">
                        <input type="hidden" name="id" value="<?= (int)$product['id'] ?>">
                        <label class="sr" for="qty">Quantity</label>
                        <input class="qty-input" type="number" id="qty" name="qty" value="1" min="1" step="1" inputmode="numeric" max="<?= min(99, (int)$product['stock']) ?>" required data-quantity aria-describedby="qty-error">
                        <button class="btn" type="submit">Add to cart</button>
                        <p class="field-error quantity-error" id="qty-error" aria-live="polite"></p>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <?php require APP_PATH . '/views/partials/customer_reviews.php'; ?>
        <?php if ($related): ?>
            <h2 class="related-title">More from <?= e($product['category_name']) ?></h2>
            <div class="product-grid">
                <?php foreach ($related as $p): require APP_PATH . '/views/partials/product_card.php'; endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
