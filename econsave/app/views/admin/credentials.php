<section class="section"><div class="wrap"><div class="card credentials">
    <h1>Account credentials</h1>
    <?php if ($credentials['delivered']): ?>
        <p>The configured mail transport accepted the credentials. Confirm receipt through the verified contact; transport acceptance does not prove mailbox delivery.</p>
    <?php else: ?>
        <?php if ($credentials['delivery_method'] === 'email'): ?><div class="alert alert-error" role="alert">Email was not accepted. The account was saved. Use a verified handoff or issue a replacement after resolving delivery.</div><?php endif; ?>
        <p>This is the only display of the temporary password. Hand it to the verified account owner. If it is lost, issue a replacement.</p>
    <?php endif; ?>
    <dl><dt>Username</dt><dd><code><?= e($credentials['username']) ?></code></dd>
        <?php if ($credentials['password'] !== null): ?><dt>Temporary password</dt><dd><code data-temporary-password><?= e($credentials['password']) ?></code></dd><?php endif; ?></dl>
    <p>Temporary credentials expire in 24 hours. The account cannot be used until its owner chooses a different password.</p>
    <a class="btn" href="<?= BASE_URL ?>/admin/user/<?= (int)$credentials['id'] ?>">Open account details</a>
    <p><a href="<?= BASE_URL ?>/admin/users">Back to users</a></p>
</div></div></section>
