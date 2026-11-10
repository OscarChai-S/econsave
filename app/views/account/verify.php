<section class="section"><div class="wrap narrow">
    <h1>Verify email</h1>
    <?php if ($result === null): ?>
        <p>Confirm your email to finish creating your account. Email verification is only required during signup.</p>
        <form method="post"><input type="hidden" name="csrf" value="<?= $csrf ?>"><button type="submit" class="btn">Verify email address</button></form>
    <?php else: ?>
        <p class="alert <?= $result ? 'alert-success' : 'alert-error' ?>" role="status"><?= $result ? 'Email verified. Your account is ready. Log in to continue; you will not need to verify again.' : 'This link is invalid, expired or already used. Return to signup verification to request another link, or log in if your account is already created.' ?></p>
    <?php endif; ?>
    <p><a href="<?= BASE_URL ?>/auth/login">Log in</a> · <a href="<?= BASE_URL ?>/account/verification">Signup verification</a></p>
</div></section>
