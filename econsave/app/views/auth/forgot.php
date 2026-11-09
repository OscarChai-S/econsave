<section class="section">
    <div class="wrap">
        <div class="card">
            <h1>Reset your password</h1>
            <p>Customers: use the email address registered to your customer account. Vendor, staff and administrator accounts use administrator-managed recovery.</p>
            <?php if ($sent): ?>
                <div class="alert alert-ok" role="status">If an eligible account matches, a reset link has been requested. Check your inbox and spam folder. Links expire after 30 minutes. If no email arrives, send an account help request.</div>
            <?php endif; ?>
            <?php if (!empty($errors['form'])): ?><div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
            <?php if ($mailAvailable): ?>
                <form method="post" action="<?= BASE_URL ?>/auth/forgot">
                    <input type="hidden" name="csrf" value="<?= $csrf ?>">
                    <div class="field">
                        <label for="recovery-email">Account email</label>
                        <input id="recovery-email" name="email" type="email" autocomplete="email" maxlength="120" required value="<?= e($email) ?>" aria-describedby="recovery-email-error" <?= err_attr($errors, 'email') ?>>
                        <p id="recovery-email-error" class="field-error"><?= err_text($errors, 'email') ?></p>
                    </div>
                    <button class="btn" type="submit">Request reset link</button>
                </form>
            <?php else: ?>
                <p>Email password resets are currently unavailable. Send an account help request to the store team. They must verify your identity before helping you regain access.</p>
            <?php endif; ?>
            <p><a href="<?= BASE_URL ?>/auth/account_help">Request administrator account help</a> · <a href="<?= BASE_URL ?>/auth/owner_recovery">Owner recovery</a> · <a href="<?= BASE_URL ?>/auth/login">Back to log in</a></p>
        </div>
    </div>
</section>
