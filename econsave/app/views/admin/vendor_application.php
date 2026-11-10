<section class="section"><div class="wrap console">
    <?php $panel = 'admin'; $here = 'applications'; require APP_PATH . '/views/partials/panel_nav.php'; ?>
    <div class="console-main"><h1>Review <?= e($application['store_name']) ?></h1>
        <p><a href="<?= BASE_URL ?>/admin/vendor_applications">Back to applications</a></p>
        <dl><dt>Applicant</dt><dd><?php if ($application['applicant_user_id'] !== null): ?><a href="<?= BASE_URL ?>/admin/user/<?= (int)$application['applicant_user_id'] ?>"><?= e($application['applicant_username']) ?></a><?php else: ?><?= e($application['contact_name']) ?> (guest application)<?php endif; ?></dd>
            <dt>SSM number</dt><dd><?= e($application['business_reg_no']) ?></dd><dt>Contact</dt><dd><?= e($application['contact_name']) ?> · <?= e($application['contact_phone']) ?></dd>
            <dt>Delivery email (not a login)</dt><dd><?= e($application['contact_email'] ?: 'Not provided') ?></dd><dt>Requested handoff</dt><dd><?= e($application['delivery_method']) ?></dd><dt>Status</dt><dd><?= e(ucfirst($application['status'])) ?></dd></dl>
        <?php if ($errors): ?><div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
        <?php if ($application['status'] === 'submitted'): ?>
            <form class="form-card" method="post" action="<?= BASE_URL ?>/admin/vendor_application_review">
                <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="id" value="<?= (int)$application['id'] ?>">
                <h2>Application decision</h2><p>Approval creates a separate vendor account. Verify the business and handoff contact first.</p>
                <div class="field"><label for="vendor-username">Vendor username (for approval)</label><input id="vendor-username" name="username" maxlength="32" autocomplete="off" value="<?= e(strtolower(post_str('username'))) ?>"></div>
                <?php $delivery = $_SERVER['REQUEST_METHOD'] === 'POST' ? post_str('delivery_method') : $application['delivery_method']; ?>
                <div class="field"><label for="vendor-delivery">Credential handoff</label><select id="vendor-delivery" name="delivery_method"><option value="handoff" <?= $delivery === 'handoff' ? 'selected' : '' ?>>Administrator handoff</option><option value="email" <?= $delivery === 'email' ? 'selected' : '' ?>>Verified contact email</option></select></div>
                <p><label><input type="checkbox" name="contact_verified" value="1" <?= post_str('contact_verified') === '1' ? 'checked' : '' ?>> I confirmed this email through an established contact.</label></p>
                <div class="field"><label for="vendor-review">Review note (required for rejection)</label><textarea id="vendor-review" name="review_note" maxlength="500" rows="3"><?= e(post_str('review_note')) ?></textarea></div>
                <div class="field"><label for="vendor-admin-password">Your administrator password</label><input id="vendor-admin-password" name="admin_password" type="password" autocomplete="current-password" required></div>
                <div class="row"><button class="btn" name="action" value="approve">Approve and create vendor</button><button class="btn-outline danger" name="action" value="reject">Reject application</button></div>
            </form>
        <?php elseif ($application['vendor_user_id']): ?><p><a href="<?= BASE_URL ?>/admin/user/<?= (int)$application['vendor_user_id'] ?>">Open provisioned vendor account</a></p><?php endif; ?>
        <h2>Review history</h2>
        <?php foreach ($events as $event): ?><p><?= e(fmt_date($event['created_at'])) ?> · <?= e(str_replace('_', ' ', $event['event_type'])) ?><?= $event['reason'] ? ' · ' . e($event['reason']) : '' ?></p><?php endforeach; ?>
    </div>
</div></section>
