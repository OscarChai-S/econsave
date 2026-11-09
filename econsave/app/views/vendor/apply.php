<section class="section"><div class="wrap"><div class="card">
    <h1>Apply to sell</h1>
    <p class="sub">An administrator reviews your store before creating a separate vendor account. Your customer account and purchases stay with you.</p>
    <?php if (isset($errors['form'])): ?><div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
    <form method="post" action="<?= BASE_URL ?>/vendor/apply">
        <input type="hidden" name="csrf" value="<?= $csrf ?>">
        <?php foreach (['store_name' => ['Store name', 'text', 60], 'business_reg_no' => ['SSM registration number', 'text', 12], 'contact_name' => ['Contact full name', 'text', 60], 'contact_phone' => ['Contact mobile number', 'tel', 32], 'contact_email' => ['Delivery email (optional)', 'email', 120]] as $key => $field): ?>
            <div class="field"><label for="apply-<?= e($key) ?>"><?= e($field[0]) ?></label>
                <input id="apply-<?= e($key) ?>" name="<?= e($key) ?>" type="<?= e($field[1]) ?>" maxlength="<?= $field[2] ?>" value="<?= e($old[$key]) ?>" <?= $key !== 'contact_email' ? 'required' : '' ?> <?= err_attr($errors, $key) ?> aria-describedby="apply-<?= e($key) ?>-error">
                <p class="field-error" id="apply-<?= e($key) ?>-error"><?= err_text($errors, $key) ?></p></div>
        <?php endforeach; ?>
        <div class="field"><label for="apply-delivery">How would you like to receive credentials?</label>
            <select name="delivery_method" id="apply-delivery"><option value="handoff" <?= $old['delivery_method'] === 'handoff' ? 'selected' : '' ?>>Administrator handoff</option><option value="email" <?= $old['delivery_method'] === 'email' ? 'selected' : '' ?>>Email, after contact verification</option></select>
            <p class="field-error"><?= err_text($errors, 'delivery_method') ?></p></div>
        <p class="hint">This email is a contact address, not your vendor login. For a classroom demo, use administrator handoff without a real mailbox.</p>
        <button class="btn" type="submit">Submit vendor application</button>
    </form>
    <p><a href="<?= BASE_URL ?>/account">Back to my account</a></p>
</div></div></section>
