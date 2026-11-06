<section class="section"><div class="wrap console">
    <?php $panel = 'admin'; $here = 'recovery'; require APP_PATH . '/views/partials/panel_nav.php'; ?>
    <div class="console-main access-request"><h1>Account access request #<?= (int)$request['id'] ?></h1>
        <p><a href="<?= BASE_URL ?>/admin/recovery_requests">Back to requests</a></p>
        <dl><dt>Claimed username</dt><dd><?= e($request['claimed_username']) ?></dd><dt>Submitted contact</dt><dd><?= e($request['contact_email'] ?: 'No email') ?> · <?= e($request['contact_phone'] ?: 'No phone') ?></dd><dt>Status</dt><dd><?= e($request['status']) ?></dd></dl>
        <p><?= nl2br(e($request['message'])) ?></p>
        <?php if ($request['target_user_id']): ?><p><a href="<?= BASE_URL ?>/admin/user/<?= (int)$request['target_user_id'] ?>">Review matching account details</a></p><?php else: ?><p>No matching account was found when the request was submitted. Do not create or grant an account from this request.</p><?php endif; ?>
        <?php if ($errors): ?><div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
        <?php if ($request['status'] === 'submitted'): ?>
            <form class="form-card" method="post" action="<?= BASE_URL ?>/admin/recovery_request_review">
                <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="id" value="<?= (int)$request['id'] ?>">
                <h2>Identity review</h2>
                <p>Use the account's established onboarding contact or verify the person in front of you. A username or contact submitted in this request is not proof.</p>
                <p><label><input type="checkbox" name="identity_verified" value="1"> I verified the account owner through an established channel.</label></p>
                <div class="field"><label for="access-review-note">Verification outcome or rejection reason</label><textarea id="access-review-note" name="review_note" maxlength="500" rows="3" required></textarea></div>
                <div class="field"><label for="access-admin-password">Your administrator password</label><input id="access-admin-password" name="admin_password" type="password" autocomplete="current-password" required></div>
                <div class="row"><?php if ($request['target_user_id']): ?><button class="btn" name="action" value="reset">Reset for verified handoff</button><?php endif; ?><button class="btn-outline danger" name="action" value="reject">Reject request</button></div>
            </form>
        <?php else: ?><p><?= e($request['review_note']) ?></p><?php endif; ?>
    </div>
</div></section>
