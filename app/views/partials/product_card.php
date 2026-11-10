<?php /* needs $p (a product row) and $csrf */ ?>
<?php $productAvailable = $p['status'] === 'live'; ?>
<article class="product" data-favorite-card="<?= (int)$p['id'] ?>">
    <?php if ($productAvailable): ?>
        <a class="product-img" href="<?= BASE_URL ?>/product/detail/<?= (int)$p['id'] ?>"
           aria-label="<?= e($p['name']) ?>"><?= product_visual($p) ?></a>
    <?php else: ?>
        <div class="product-img" aria-label="<?= e($p['name']) ?>"><?= product_visual($p) ?></div>
    <?php endif; ?>
    <div class="product-body">
        <h3><?php if ($productAvailable): ?><a href="<?= BASE_URL ?>/product/detail/<?= (int)$p['id'] ?>"><?= e($p['name']) ?></a><?php else: ?><?= e($p['name']) ?><?php endif; ?></h3>
        <p class="price"><?= money($p['price']) ?> <small><?= e($p['unit']) ?></small></p>
        <?php if (!empty($p['rating_count'])): ?><p class="hint"><?= e(number_format((float)$p['rating_average'], 1)) ?> / 5 · <?= (int)$p['rating_count'] ?> customer reviews</p><?php endif; ?>
        <?php if (!empty($p['vendor_store'])): ?><p class="seller">by <?= e($p['vendor_store']) ?></p><?php endif; ?>
        <?php if (!can_buy($_SESSION['user']['role'] ?? 'customer')): ?>
            <a class="btn-outline" href="<?= BASE_URL ?>/product/detail/<?= (int)$p['id'] ?>">View product</a>
        <?php elseif (!$productAvailable): ?>
            <span class="btn btn-disabled">No longer available</span>
        <?php elseif ((int)$p['stock'] < 1): ?>
            <span class="btn btn-disabled">Out of stock</span>
        <?php else: ?>
            <?php if ((int)$p['stock'] <= 5): ?><p class="few">Only <?= (int)$p['stock'] ?> left</p><?php endif; ?>
            <form method="post" action="<?= BASE_URL ?>/cart/add" data-cart-add>
                <input type="hidden" name="csrf" value="<?= $csrf ?>">
                <input type="hidden" name="back" value="<?= e(current_path()) ?>">
                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                <input type="hidden" name="qty" value="1">
                <button class="btn" type="submit">Add to cart</button>
            </form>
        <?php endif; ?>
        <?php if (can_buy($_SESSION['user']['role'] ?? 'customer')): ?>
            <div class="product-favorite">
                <?php $favoriteProduct = $p; $favoriteTextOnly = true; require APP_PATH . '/views/partials/favorite_form.php'; unset($favoriteTextOnly); ?>
            </div>
        <?php endif; ?>
    </div>
</article>
