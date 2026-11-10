<section class="auth"><div class="wrap"><div class="card">
    <h1>Become a vendor</h1>
    <p class="sub">Apply to sell on Econsave. No login or customer account is needed. An administrator will review your business and create your vendor account after approval.</p>
    <?php if (isset($errors['form'])): ?><div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
    <form method="post" action="<?= BASE_URL ?>/vendor/apply">
        <input type="hidden" name="csrf" value="<?= $csrf ?>">
        <?php foreach (['store_name' => ['Store name', 'text', 60, 'organization'], 'business_reg_no' => ['SSM registration number', 'text', 12, 'off'], 'contact_name' => ['Contact full name', 'text', 60, 'name'], 'contact_phone' => ['Contact mobile number', 'tel', 32, 'tel'], 'contact_email' => ['Contact email (optional)', 'email', 120, 'email']] as $key => $field): ?>
            <div class="field"><label for="apply-<?= e($key) ?>"><?= e($field[0]) ?></label>
                <input id="apply-<?= e($key) ?>" name="<?= e($key) ?>" type="<?= e($field[1]) ?>" maxlength="<?= $field[2] ?>" autocomplete="<?= e($field[3]) ?>" <?= $key === 'business_reg_no' ? 'inputmode="numeric" pattern="[0-9]{12}"' : '' ?> value="<?= e($old[$key]) ?>" <?= $key !== 'contact_email' ? 'required' : '' ?> <?= err_attr($errors, $key) ?> aria-describedby="apply-<?= e($key) ?>-error">
                <p class="field-error" id="apply-<?= e($key) ?>-error"><?= err_text($errors, $key) ?></p></div>
        <?php endforeach; ?>
        <div class="field"><label for="apply-delivery">How would you like to receive credentials?</label>
            <select name="delivery_method" id="apply-delivery" <?= err_attr($errors, 'delivery_method') ?> aria-describedby="apply-delivery-error"><option value="handoff" <?= $old['delivery_method'] === 'handoff' ? 'selected' : '' ?>>Administrator handoff</option><option value="email" <?= $old['delivery_method'] === 'email' ? 'selected' : '' ?>>Email, after contact verification</option></select>
            <p class="field-error" id="apply-delivery-error"><?= err_text($errors, 'delivery_method') ?></p></div>
        <p class="hint">After approval, an administrator will provide your vendor username and temporary password using your chosen method. Email is required only for email delivery.</p>
        <button class="btn" type="submit">Submit vendor application</button>
    </form>
    <p><a href="<?= BASE_URL ?>/">Back to home</a></p>
</div></div></section>
