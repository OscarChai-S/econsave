<section class="section"><div class="wrap"><div class="card">
    <h1>Request account access help</h1>
    <p>For username-only accounts or unavailable customer email recovery, an administrator can review your request. No real mailbox is required for an in-person handoff.</p>
    <p>A request does not grant account access. The administrator must verify you through an established contact or in person. Never submit passwords.</p>
    <?php if ($sent): ?><div class="alert alert-ok" role="status">Your request has been saved. If an eligible account matches, an administrator will review it and verify the owner before arranging access.</div><?php endif; ?>
    <?php if (isset($errors['form'])): ?><div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
    <form method="post" action="<?= BASE_URL ?>/auth/account_help">
        <input type="hidden" name="csrf" value="<?= $csrf ?>">
        <?php foreach (['username' => ['Account username', 'text', 32], 'contact_email' => ['Contact email (optional)', 'email', 120], 'contact_phone' => ['Contact mobile (optional)', 'tel', 32]] as $key => $field): ?>
            <div class="field"><label for="help-<?= e($key) ?>"><?= e($field[0]) ?></label><input id="help-<?= e($key) ?>" name="<?= e($key) ?>" type="<?= e($field[1]) ?>" maxlength="<?= $field[2] ?>" value="<?= e($old[$key]) ?>" <?= $key === 'username' ? 'required' : '' ?> <?= err_attr($errors, $key) ?> aria-describedby="help-<?= e($key) ?>-error"><p class="field-error" id="help-<?= e($key) ?>-error"><?= err_text($errors, $key) ?></p></div>
        <?php endforeach; ?>
        <div class="field"><label for="access-message">Describe the access problem and how to arrange verification</label><textarea id="access-message" name="message" rows="4" minlength="20" maxlength="2000" required <?= err_attr($errors, 'message') ?> aria-describedby="access-message-error"><?= e($old['message']) ?></textarea><p class="field-error" id="access-message-error"><?= err_text($errors, 'message') ?></p></div>
        <button class="btn" type="submit">Submit account help request</button>
    </form>
    <p><a href="<?= BASE_URL ?>/auth/forgot">Customer email recovery</a> · <a href="<?= BASE_URL ?>/auth/owner_recovery">Owner recovery</a> · <a href="<?= BASE_URL ?>/auth/login">Log in</a></p>
</div></div></section>
