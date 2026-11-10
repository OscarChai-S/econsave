<section class="auth"><div class="wrap"><div class="card">
    <h1>Vendor application</h1>
    <dl><dt>Application reference</dt><dd>#<?= (int)$application['id'] ?></dd><dt>Store</dt><dd><?= e($application['store_name']) ?></dd><dt>SSM number</dt><dd><?= e($application['business_reg_no']) ?></dd><dt>Status</dt><dd><?= e(ucfirst($application['status'])) ?></dd></dl>
    <?php if ($application['review_note']): ?><p><?= e($application['review_note']) ?></p><?php endif; ?>
    <?php if ($application['status'] === 'approved'): ?>
        <p>Your vendor account is ready. The administrator will provide your username and temporary password through the agreed contact.</p>
        <a class="btn" href="<?= BASE_URL ?>/auth/login">Log in as a vendor</a>
    <?php elseif ($application['status'] === 'submitted'): ?>
        <p>An administrator will review your application. No vendor account has been created yet.</p>
        <form method="post" action="<?= BASE_URL ?>/vendor/application_withdraw"><input type="hidden" name="csrf" value="<?= $csrf ?>"><button class="btn-outline" type="submit">Withdraw application</button></form>
    <?php else: ?><a class="btn" href="<?= BASE_URL ?>/vendor/apply">Revise and resubmit</a><?php endif; ?>
    <?php if ($application['applicant_user_id'] === null): ?><p class="hint">You can check this status page again in this browser while your session is active. Keep your application reference if you need to <a href="<?= BASE_URL ?>/support">contact support</a>.</p><?php endif; ?>
    <p><a href="<?= BASE_URL ?>/">Back to home</a></p>
</div></div></section>
