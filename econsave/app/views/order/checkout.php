<?php
/* fields: [key, label, type, grid width] */
$fields = [['name', 'Full name', 'text', ''], ['phone', 'Mobile number', 'tel', ''],
           ['address', 'Address', 'text', 'full'], ['city', 'City', 'text', ''], ['postcode', 'Postcode', 'text', '']];
?>
<section class="page-head">
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb"><a href="<?= BASE_URL ?>/cart">Cart</a> / <span>Checkout</span></nav>
        <h1>Checkout</h1>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <form method="post" action="<?= BASE_URL ?>/order/checkout" class="layout-2" novalidate>
            <input type="hidden" name="csrf" value="<?= $csrf ?>">

            <div class="form-card">
                <?php if (!empty($errors['form'])): ?><div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>

                <h2>Delivery details</h2>
                <div class="form-grid">
                    <?php foreach ($fields as $f): ?>
                        <div class="field <?= $f[3] ?>">
                            <label for="co_<?= $f[0] ?>"><?= $f[1] ?></label>
                            <input type="<?= $f[2] ?>" id="co_<?= $f[0] ?>" name="<?= $f[0] ?>" value="<?= e($old[$f[0]]) ?>"
                                   <?= isset($errors[$f[0]]) ? 'aria-invalid="true"' : '' ?>>
                            <p class="field-error"><?= e($errors[$f[0]] ?? '') ?></p>
                        </div>
                    <?php endforeach; ?>
                    <div class="field full">
                        <label for="co_slot">Delivery time</label>
                        <select id="co_slot" name="slot">
                            <?php foreach ($slots as $s): ?><option <?= $old['slot'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
                        </select>
                        <p class="field-error"><?= e($errors['slot'] ?? '') ?></p>
                    </div>
                </div>

                <h2>Payment</h2>
                <fieldset class="options">
                    <legend class="sr">Payment method</legend>
                    <?php foreach ($methods as $key => $label): ?>
                        <label><input type="radio" name="payment" value="<?= e($key) ?>" <?= $old['payment'] === $key ? 'checked' : '' ?>> <?= e($label) ?></label>
                    <?php endforeach; ?>
                </fieldset>
                <p class="hint">No real payment is taken in this project. The method is only saved with your order.</p>
            </div>

            <aside class="summary">
                <h2>Your order</h2>
                <?php foreach ($cart['items'] as $it): ?>
                    <div class="sum-row"><span><?= e($it['name']) ?> × <?= (int)$it['qty'] ?></span><span><?= money($it['line']) ?></span></div>
                <?php endforeach; ?>
                <div class="sum-row"><span>Delivery</span><span><?= $cart['delivery'] > 0 ? money($cart['delivery']) : 'Free' ?></span></div>
                <div class="sum-row total"><span>Total</span><span><?= money($cart['total']) ?></span></div>
                <button type="submit" class="btn">Place order</button>
            </aside>
        </form>
    </div>
</section>
