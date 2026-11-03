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
            <input type="hidden" name="address_id" value="<?= (int)$address['id'] ?>">

            <div class="form-card">
                <?php if (!empty($errors['form'])): ?><div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>

                <h2>Delivery address</h2>
                <article class="address-card is-default">
                    <header>
                        <strong><?= e($address['label']) ?></strong>
                        <span class="pill pill-approved">Delivery address</span>
                    </header>
                    <p><?= e($address['recipient']) ?> · <?= e($address['phone']) ?></p>
                    <p><?= e($address['line']) ?><br><?= e($address['postcode']) ?> <?= e($address['city']) ?></p>
                    <div class="actions"><button class="btn-outline" type="submit" name="intent" value="address" formnovalidate>Change or add an address</button></div>
                </article>

                <h2>Requested delivery window</h2>
                <div class="field">
                    <label class="sr" for="co_slot">Delivery time</label>
                    <select id="co_slot" name="slot" aria-describedby="co-slot-error" <?= err_attr($errors, 'slot') ?>>
                        <option value="">Choose a dated delivery window</option>
                        <?php foreach ($slots as $s): ?><option <?= $old['slot'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
                    </select>
                    <p class="field-error" id="co-slot-error"><?= err_text($errors, 'slot') ?></p>
                </div>
                <p class="hint">Windows close one hour before the start time. This is a delivery request, not a reserved slot.</p>

                <h2>Payment</h2>
                <fieldset class="options" aria-describedby="co-payment-error">
                    <legend class="sr">Payment method</legend>
                    <?php foreach ($methods as $key => $label): ?>
                        <label><input type="radio" name="payment" value="<?= e($key) ?>" <?= $old['payment'] === $key ? 'checked' : '' ?>> <?= e($label) ?></label>
                    <?php endforeach; ?>
                </fieldset>
                <p class="field-error" id="co-payment-error"><?= err_text($errors, 'payment') ?></p>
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
