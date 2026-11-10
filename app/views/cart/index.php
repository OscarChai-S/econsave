<section class="page-head">
    <div class="wrap cart-heading">
        <div>
            <h1>Your cart</h1>
            <p class="lead" data-cart-description><?= $cart['items'] ? count($cart['items']) . ' item' . (count($cart['items']) === 1 ? '' : 's') . ' in your cart.' : 'Nothing here yet.' ?></p>
        </div>
        <a class="favorites-link cart-favorites-link" href="<?= BASE_URL ?>/favorites" aria-label="Favorites" title="Favorites"><?= heart_icon() ?></a>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <div class="box empty-box" data-cart-empty <?= $cart['items'] ? 'hidden' : '' ?>>
            <p>Your cart is empty. Pick a category to start shopping.</p>
            <a class="btn" href="<?= BASE_URL ?>/#categories">Start shopping</a>
        </div>
    <?php if ($cart['items']): ?>
        <div class="layout-2" data-cart-content>
            <form method="post" action="<?= BASE_URL ?>/cart/update" id="cart-form" data-cart-form data-draft-version="<?= e($_SESSION['cart_draft_revision'] ?? '') ?>" data-draft-key="econsave-cart-<?= (int)($_SESSION['user']['id'] ?? 0) ?>">
                <input type="hidden" name="csrf" value="<?= $csrf ?>">
                <button type="submit" hidden>Save quantities</button>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Item</th><th>Price</th><th>Quantity</th><th>Total</th><th><span class="sr">Remove</span></th></tr></thead>
                        <tbody>
                        <?php foreach ($cart['items'] as $it): ?>
                            <tr data-cart-item data-product-id="<?= (int)$it['id'] ?>">
                                <td>
                                    <div class="item-cell"><span class="thumb" aria-hidden="true"><?= product_visual($it) ?></span>
                                        <span><a href="<?= BASE_URL ?>/product/detail/<?= (int)$it['id'] ?>"><?= e($it['name']) ?></a>
                                        <?php if ($it['short']): ?><br><small class="few">Only <?= (int)$it['stock'] ?> in stock</small><?php endif; ?></span>
                                        <?php $favoriteProduct = $it; $favoriteFormId = 'favorite-cart-' . (int)$it['id']; require APP_PATH . '/views/partials/favorite_button.php'; unset($favoriteFormId); ?>
                                    </div>
                                </td>
                                <td data-unit-price><?= money($it['price']) ?></td>
                                <td><input class="qty-input" type="number" name="qty[<?= (int)$it['id'] ?>]" value="<?= (int)$it['qty'] ?>" min="1" step="1" inputmode="numeric" max="<?= max(1, min(99, (int)$it['stock'])) ?>" required data-quantity data-price="<?= e($it['price']) ?>"
                                           aria-label="Quantity for <?= e($it['name']) ?>" aria-describedby="qty-error-<?= (int)$it['id'] ?>">
                                    <p class="field-error quantity-error" id="qty-error-<?= (int)$it['id'] ?>" aria-live="polite"></p>
                                </td>
                                <td data-line-total><?= money($it['line']) ?></td>
                                <td><button type="submit" name="remove" value="<?= (int)$it['id'] ?>" class="link-btn danger" formnovalidate aria-label="Remove <?= e($it['name']) ?>">Remove</button></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="hint" data-cart-status role="status" aria-live="polite" aria-atomic="true" hidden>Quantities save automatically.</p>
                <button class="btn-small" type="button" data-cart-retry hidden>Retry saving</button>
                <p class="after-table">
                    <noscript><button class="btn" type="submit">Update cart</button></noscript>
                    <a class="btn btn-ghost" href="<?= BASE_URL ?>/#categories">Continue shopping</a>
                </p>
            </form>

            <aside class="summary">
                <h2>Order summary</h2>
                <div class="sum-row"><span>Subtotal</span><span data-cart-subtotal><?= money($cart['subtotal']) ?></span></div>
                <div class="sum-row"><span>Delivery</span><span data-cart-delivery data-fee="<?= DELIVERY_FEE ?>" data-free-from="<?= FREE_DELIVERY_FROM ?>"><?= $cart['delivery'] > 0 ? money($cart['delivery']) : 'Free' ?></span></div>
                <div class="sum-row total"><span>Total</span><span data-cart-total><?= money($cart['total']) ?></span></div>
                <p class="hint" data-cart-free-hint <?= $cart['subtotal'] >= FREE_DELIVERY_FROM ? 'hidden' : '' ?>>Spend <?= money(max(0, FREE_DELIVERY_FROM - $cart['subtotal'])) ?> more for free delivery.</p>
                <button class="btn" type="submit" form="cart-form" name="intent" value="checkout">Go to checkout</button>
            </aside>
        </div>
        <?php foreach ($cart['items'] as $it): ?>
            <form id="favorite-cart-<?= (int)$it['id'] ?>" method="post" action="<?= BASE_URL ?>/favorites/update"
                  data-favorite-form data-favorite-id="<?= (int)$it['id'] ?>">
                <input type="hidden" name="csrf" value="<?= $csrf ?>">
                <input type="hidden" name="back" value="/cart">
                <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                <input type="hidden" name="favorite" value="<?= favorites_has($it['id']) ? '0' : '1' ?>">
            </form>
        <?php endforeach; ?>
    <?php endif; ?>
    </div>
</section>
