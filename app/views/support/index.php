<section class="page-head">
    <div class="wrap">
        <h1>How can we help?</h1>
        <p class="lead">Delivery information, account help and a direct route to the store team.</p>
    </div>
</section>
<section class="section">
    <div class="wrap layout-2">
        <div class="help-topics">
            <h2>Shopping with Econsave</h2>
            <details open><summary>How much is delivery?</summary><p>Delivery is <?= money(DELIVERY_FEE) ?> for orders below <?= money(FREE_DELIVERY_FROM) ?>, and free from <?= money(FREE_DELIVERY_FROM) ?>. Your cart shows the full total before checkout.</p></details>
            <details><summary>How do delivery windows work?</summary><p>Choose a dated window at checkout. Windows close one hour before they start. This is a requested delivery time, not a reserved delivery slot. The store team handles fulfilment.</p></details>
            <details><summary>Can I shop without an account?</summary><p>Yes. Browse and add items to your cart first. Log in when you are ready to checkout so your delivery address and order can be saved.</p></details>
            <details><summary>Can I change or cancel an order?</summary><p>You can cancel from My orders while the order is still waiting to be packed. Once packing starts, send an order help request.</p></details>
            <details><summary>Is a real payment taken?</summary><p>No. This project records your selected payment method with the order. It does not collect card details or take a real payment.</p></details>
            <details><summary>I forgot my password</summary><p><a href="<?= BASE_URL ?>/auth/forgot">Customer email recovery</a> or <a href="<?= BASE_URL ?>/auth/account_help">username account access help</a>. Administrators verify identity before helping. Never send your password.</p></details>
        </div>
        <form class="form-card" method="post" action="<?= BASE_URL ?>/support" id="request">
            <input type="hidden" name="csrf" value="<?= $csrf ?>">
            <h2>Send a help request</h2>
            <p>Include an order number if you have one. Never include passwords or payment details.</p>
            <?php if (!empty($errors['form'])): ?><div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
            <div class="field"><label for="help-email">Your email</label><input type="email" id="help-email" name="email" autocomplete="email" maxlength="120" required value="<?= e($old['email']) ?>" aria-describedby="help-email-error" <?= err_attr($errors, 'email') ?>><p class="field-error" id="help-email-error"><?= err_text($errors, 'email') ?></p></div>
            <div class="field"><label for="help-topic">What do you need help with?</label><select id="help-topic" name="topic" aria-describedby="help-topic-error" <?= err_attr($errors, 'topic') ?>><?php foreach (['order' => 'An order', 'delivery' => 'Delivery', 'account' => 'My account', 'product' => 'A product'] as $key => $label): ?><option value="<?= $key ?>" <?= $old['topic'] === $key ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select><p class="field-error" id="help-topic-error"><?= err_text($errors, 'topic') ?></p></div>
            <div class="field"><label for="help-message">Your message</label><textarea id="help-message" name="message" rows="5" minlength="20" maxlength="2000" required aria-describedby="help-message-error" <?= err_attr($errors, 'message') ?>><?= e($old['message']) ?></textarea><p class="field-error" id="help-message-error"><?= err_text($errors, 'message') ?></p></div>
            <button class="btn" type="submit">Send help request</button>
        </form>
    </div>
</section>
