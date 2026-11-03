<?php /* needs $p (a product row) and $csrf */ ?>
<article class="product">
    <a class="product-img" href="<?= BASE_URL ?>/product/detail/<?= (int)$p['id'] ?>"
       aria-label="<?= e($p['name']) ?>"><?= product_visual($p) ?></a>
    <div class="product-body">
        <h3><a href="<?= BASE_URL ?>/product/detail/<?= (int)$p['id'] ?>"><?= e($p['name']) ?></a></h3>
        <p class="price"><?= money($p['price']) ?> <small><?= e($p['unit']) ?></small></p>
        <?php if (!empty($p['vendor_store'])): ?><p class="seller">by <?= e($p['vendor_store']) ?></p><?php endif; ?>
        <?php if ((int)$p['stock'] < 1): ?>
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
    </div>
</article>
