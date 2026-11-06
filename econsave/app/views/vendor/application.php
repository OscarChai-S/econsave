<section class="section"><div class="wrap"><div class="card">
    <h1>Vendor application</h1>
    <dl><dt>Store</dt><dd><?= e($application['store_name']) ?></dd><dt>SSM number</dt><dd><?= e($application['business_reg_no']) ?></dd><dt>Status</dt><dd><?= e(ucfirst($application['status'])) ?></dd></dl>
    <?php if ($application['review_note']): ?><p><?= e($application['review_note']) ?></p><?php endif; ?>
    <?php if ($application['status'] === 'approved'): ?>
        <p>Your separate vendor account is ready. The administrator will hand over its username and temporary password through the agreed contact. Your customer login remains unchanged.</p>
    <?php elseif ($application['status'] === 'submitted'): ?>
        <p>An administrator will review your application. No vendor account has been created yet.</p>
        <form method="post" action="<?= BASE_URL ?>/vendor/application_withdraw"><input type="hidden" name="csrf" value="<?= $csrf ?>"><button class="btn-outline" type="submit">Withdraw application</button></form>
    <?php else: ?><a class="btn" href="<?= BASE_URL ?>/vendor/apply">Revise and resubmit</a><?php endif; ?>
    <p><a href="<?= BASE_URL ?>/account">Back to my account</a></p>
</div></div></section>
