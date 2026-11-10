<section class="section"><div class="wrap narrow">
    <h1>Customer email</h1>
    <p><strong><?= e($me['email']) ?></strong> · <?= $me['email_verified_at'] ? 'Verified' : 'Verification needed' ?></p>
    <p>Verify your email before checkout or submitting customer reviews. You can browse, manage your cart and save Favorites while waiting.</p>
    <?php if ($error): ?><p class="alert alert-error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <?php if ($mailProblem): ?><p class="alert alert-error"><?= e($mailProblem) ?> Contact support for help configuring delivery.</p><?php endif; ?>
    <?php if (MAIL_MODE === 'local'): ?><p class="hint">Development capture is enabled. Ask the local administrator to open Test email capture. Following a captured link demonstrates the token flow; it does not prove ownership of a real mailbox.</p><?php endif; ?>
    <?php if (!$me['email_verified_at']): ?>
        <form method="post" class="box">
            <input type="hidden" name="csrf" value="<?= $csrf ?>">
            <button class="btn" type="submit" <?= $mailProblem ? 'disabled' : '' ?>>Request verification email</button>
            <p class="hint">Links expire after 30 minutes. Wait 60 seconds between requests; maximum five per hour.</p>
        </form>
    <?php endif; ?>
    <form method="post" class="form-card">
        <h2>Change email</h2>
        <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="action" value="email">
        <div class="field"><label for="new-email">New customer email</label><input id="new-email" name="email" type="email" required maxlength="120" autocomplete="email"></div>
        <div class="field"><label for="email-password">Current password</label><input id="email-password" name="current_password" type="password" required autocomplete="current-password"></div>
        <p class="hint">Changing email invalidates previous verification and recovery links and requires verification again.</p>
        <button class="btn" type="submit">Save email and request verification</button>
    </form>
    <p><a href="<?= BASE_URL ?>/account">Back to my account</a></p>
</div></section>
