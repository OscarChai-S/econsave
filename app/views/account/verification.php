<section class="section"><div class="wrap narrow">
    <h1><?= $registration ? 'Finish creating your account' : 'Customer email' ?></h1>
    <p><strong><?= e($me['email']) ?></strong></p>
    <p><?= $registration ? 'Check your email and confirm the link to complete account creation. You only need to do this once, during signup.' : 'Email verification is only required during account creation. Updating your email does not require another verification.' ?></p>
    <?php if ($staged): ?><p>Your account has not been created yet. Confirm a valid verification link to finish signing up.</p><?php endif; ?>
    <?php if ($error): ?><p class="alert alert-error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <?php if ($mailProblem): ?><p class="alert alert-error"><?= e($mailProblem) ?> Contact support for help configuring delivery.</p><?php endif; ?>
    <?php if ($registration && MAIL_MODE === 'local'): ?><p class="hint">Development capture is enabled. Ask the local administrator to open Test email capture. Following a captured link demonstrates the token flow; it does not prove ownership of a real mailbox.</p><?php endif; ?>
    <?php if ($registration): ?>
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
        <p class="hint"><?= $registration ? 'Correct your signup email if needed. Previous verification links will stop working.' : 'Changing email invalidates previous recovery links. No further email verification is required.' ?></p>
        <button class="btn" type="submit"><?= $registration ? 'Save email and send signup link' : 'Save email' ?></button>
    </form>
    <p><a href="<?= BASE_URL ?><?= $registration ? '/auth/login' : '/account' ?>"><?= $registration ? 'Back to login' : 'Back to my account' ?></a></p>
</div></section>
