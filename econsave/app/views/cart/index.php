<section class="page-head">
    <div class="wrap">
        <h1>Your cart</h1>
        <p class="lead"><?= $cart['items'] ? count($cart['items']) . ' item' . (count($cart['items']) === 1 ? '' : 's') . ' in your cart.' : 'Nothing here yet.' ?></p>
    </div>
</section>

<section class="section">
    <div class="wrap">
    <?php if (!$cart['items']): ?>
        <div class="box empty-box">
            <p>Your cart is empty. Pick a category to start shopping.</p>
            <a class="btn" href="<?= BASE_URL ?>/#categories">Start shopping</a>
        </div>
    <?php else: ?>
        <div class="layout-2">
            <form method="post" action="<?= BASE_URL ?>/cart/update">
                <input type="hidden" name="csrf" value="<?= $csrf ?>">
                <button type="submit" class="sr" tabindex="-1">Update cart</button><!-- makes Enter update instead of remove -->
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Item</th><th>Price</th><th>Quantity</th><th>Total</th><th><span class="sr">Remove</span></th></tr></thead>
                        <tbody>
                        <?php foreach ($cart['items'] as $it): ?>
                            <tr>
                                <td>
                                    <div class="item-cell"><span class="thumb" aria-hidden="true"><?= product_visual($it) ?></span>
                                        <span><a href="<?= BASE_URL ?>/product/detail/<?= (int)$it['id'] ?>"><?= e($it['name']) ?></a>
                                        <?php if ($it['short']): ?><br><small class="few">Only <?= (int)$it['stock'] ?> in stock</small><?php endif; ?></span>
                                    </div>
                                </td>
                                <td><?= money($it['price']) ?></td>
                                <td><input class="qty-input" type="number" name="qty[<?= (int)$it['id'] ?>]" value="<?= (int)$it['qty'] ?>" min="1" max="99"
                                           aria-label="Quantity for <?= e($it['name']) ?>"></td>
                                <td><?= money($it['line']) ?></td>
                                <td><button type="submit" name="remove" value="<?= (int)$it['id'] ?>" class="link-btn danger">Remove</button></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="after-table">
                    <button class="btn" type="submit">Update cart</button>
                    <a class="btn btn-ghost" href="<?= BASE_URL ?>/#categories">Continue shopping</a>
                </p>
            </form>

            <aside class="summary">
                <h2>Order summary</h2>
                <div class="sum-row"><span>Subtotal</span><span><?= money($cart['subtotal']) ?></span></div>
                <div class="sum-row"><span>Delivery</span><span><?= $cart['delivery'] > 0 ? money($cart['delivery']) : 'Free' ?></span></div>
                <div class="sum-row total"><span>Total</span><span><?= money($cart['total']) ?></span></div>
                <?php if ($cart['delivery'] > 0): ?>
                    <p class="hint">Spend <?= money(FREE_DELIVERY_FROM - $cart['subtotal']) ?> more for free delivery.</p>
                <?php endif; ?>
                <a class="btn" href="<?= BASE_URL ?>/order/checkout">Go to checkout</a>
            </aside>
        </div>
    <?php endif; ?>
    </div>
</section>
