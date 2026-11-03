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
            <div class="detail-img"><?= product_visual($product) ?></div>
            <div>
                <h1><?= e($product['name']) ?></h1>
                <p class="price"><?= money($product['price']) ?> <small><?= e($product['unit']) ?></small></p>
                <p class="seller">Sold by <strong><?= e($product['vendor_store'] ?: 'Econsave') ?></strong></p>
                <?php if ($product['description'] !== ''): ?><p><?= nl2br(e($product['description'])) ?></p><?php endif; ?>

                <?php if ((int)$product['stock'] < 1): ?>
                    <p class="few">Out of stock for now.</p>
                <?php else: ?>
                    <p class="<?= (int)$product['stock'] <= 5 ? 'few' : 'instock' ?>"><?= (int)$product['stock'] <= 5 ? 'Only ' . (int)$product['stock'] . ' left' : 'In stock' ?></p>
                    <form method="post" action="<?= BASE_URL ?>/cart/add" class="row" data-cart-add>
                        <input type="hidden" name="csrf" value="<?= $csrf ?>">
                        <input type="hidden" name="back" value="<?= e(current_path()) ?>">
                        <input type="hidden" name="id" value="<?= (int)$product['id'] ?>">
                        <label class="sr" for="qty">Quantity</label>
                        <input class="qty-input" type="number" id="qty" name="qty" value="1" min="1" max="<?= min(99, (int)$product['stock']) ?>">
                        <button class="btn" type="submit">Add to cart</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($related): ?>
            <h2 class="related-title">More from <?= e($product['category_name']) ?></h2>
            <div class="product-grid">
                <?php foreach ($related as $p): require APP_PATH . '/views/partials/product_card.php'; endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
