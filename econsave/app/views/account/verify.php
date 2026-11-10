<section class="section"><div class="wrap narrow">
    <h1>Verify email</h1>
    <?php if ($result === null): ?>
        <p>Confirm the email address linked to this verification message.</p>
        <form method="post"><input type="hidden" name="csrf" value="<?= $csrf ?>"><button type="submit" class="btn">Verify email address</button></form>
    <?php else: ?>
        <p class="alert <?= $result ? 'alert-success' : 'alert-error' ?>" role="status"><?= $result ? 'Email verified. You can now check out and write reviews for delivered purchases.' : 'This link is invalid, expired or already used. Sign in to request another verification email.' ?></p>
    <?php endif; ?>
    <p><a href="<?= BASE_URL ?>/account/verification">Customer email settings</a></p>
</div></section>
