<section class="section">
    <div class="wrap console">
        <?php $panel = 'admin'; $here = 'users'; require APP_PATH . '/views/partials/panel_nav.php'; ?>
        <div class="console-main">
            <nav class="crumbs" aria-label="Breadcrumb"><a href="<?= BASE_URL ?>/admin/users">Users</a> / <span>User details</span></nav>
            <div class="console-head">
                <div class="profile">
                    <span class="avatar big" aria-hidden="true"><?= profile_visual($member) ?></span>
                    <div><h1><?= e($member['full_name']) ?></h1><p class="sub">User #<?= (int)$member['id'] ?> · Joined <?= e(fmt_date($member['created_at'])) ?></p></div>
                </div>
                <a class="btn btn-ghost" href="<?= BASE_URL ?>/admin/users">Back to users</a>
            </div>
            <div class="two-col even">
                <div class="box member-details">
                    <h2>Account details</h2>
                    <dl>
                        <dt>Username</dt><dd><?= e($member['username']) ?></dd>
                        <dt><?= $member['role'] === 'customer' ? 'Customer email' : 'Contact email (not a login)' ?></dt><dd><?= e(($member['role'] === 'customer' ? $member['email'] : $member['contact_email']) ?: 'Not provided') ?></dd>
                        <dt>Password change required</dt><dd><?= $member['must_change_password'] ? 'Yes' : 'No' ?></dd>
                        <dt>Mobile number</dt><dd><?= e($member['phone']) ?></dd>
                        <dt>Role</dt><dd><span class="pill pill-role"><?= e(role_label($member['role'])) ?></span></dd>
                        <dt>Status</dt><dd><span class="pill pill-<?= e(account_status_class($member['status'])) ?>"><?= e(account_status_label($member['status'])) ?></span></dd>
                        <?php if ($member['status'] === 'suspended' && !empty($member['suspend_reason'])): ?>
                            <dt>Suspension reason</dt><dd><?= e($member['suspend_reason']) ?></dd>
                        <?php endif; ?>
                        <?php if ($member['role'] === 'vendor'): ?>
                            <dt>Store</dt><dd><?= e($member['store_name']) ?></dd>
                            <dt>SSM registration</dt><dd><?= e($member['business_reg_no']) ?></dd>
                        <?php endif; ?>
                    </dl>
                    <p class="hint">Manage roles and account status from the Users list.</p>
                </div>
                <div class="box">
                    <h2>Delivery addresses</h2>
                    <?php if (!$addresses): ?><p class="empty">No saved addresses.</p><?php endif; ?>
                    <?php foreach ($addresses as $address): ?>
                        <p><strong><?= e($address['label']) ?></strong><?= $address['is_default'] ? ' · Delivery address' : '' ?><br>
                            <?= e($address['recipient']) ?> · <?= e($address['phone']) ?><br>
                            <?= e($address['line']) ?><br><?= e($address['postcode']) ?> <?= e($address['city']) ?></p>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php if ((int)$member['id'] !== (int)$_SESSION['user']['id']): ?>
                <form class="form-card" method="post" action="<?= BASE_URL ?>/admin/user_reset">
                    <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="id" value="<?= (int)$member['id'] ?>">
                    <input type="hidden" name="reset_guard" value="<?= e(account_reset_guard($member)) ?>">
                    <h2>Reset account access</h2><p>Verify identity using the established account contact or in person. The reset keeps the account's status and invalidates its old password and sessions.</p>
                    <p><label><input type="checkbox" name="identity_verified" value="1" required> I verified the account owner through an established channel.</label></p>
                    <div class="field"><label for="reset-review-note">Verification outcome (20–500 characters; no secrets)</label><textarea id="reset-review-note" name="review_note" minlength="20" maxlength="500" rows="3" required></textarea></div>
                    <div class="field"><label for="reset-admin-password">Your administrator password</label><input id="reset-admin-password" name="admin_password" type="password" autocomplete="current-password" required></div>
                    <button class="btn-outline" type="submit">Generate temporary credentials for handoff</button>
                </form>
            <?php endif; ?>
            <h2>Recent orders</h2>
            <?php if (!$orders): ?>
                <p class="empty">No orders yet.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Order</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td><a href="<?= BASE_URL ?>/order/view/<?= e($order['order_no']) ?>"><?= e($order['order_no']) ?></a></td>
                                <td><?= e(fmt_date($order['created_at'])) ?></td><td><?= (int)$order['item_count'] ?></td><td><?= money($order['total']) ?></td>
                                <td><span class="pill pill-<?= e($order['status']) ?>"><?= e(status_label($order['status'])) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="hint">Showing the latest five orders.</p>
            <?php endif; ?>
        </div>
    </div>
</section>
