<section class="page-head">
    <div class="wrap">
        <div class="profile">
            <span class="avatar big" aria-hidden="true"><?= e(initial_of($me['full_name'])) ?></span>
            <div>
                <h1><?= e($me['full_name']) ?></h1>
                <p class="lead"><span class="pill pill-role"><?= e(role_label($me['role'])) ?></span> <?= e($me['email']) ?></p>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <div class="two-col even">
            <div class="box">
                <h2>Profile</h2>
                <form method="post" action="<?= BASE_URL ?>/account" novalidate>
                    <input type="hidden" name="csrf" value="<?= $csrf ?>">
                    <input type="hidden" name="form" value="profile">
                    <div class="field">
                        <label for="ac_name">Full name</label>
                        <input type="text" id="ac_name" name="full_name" value="<?= e($old['full_name']) ?>" <?= isset($profileErrors['full_name']) ? 'aria-invalid="true"' : '' ?>>
                        <p class="field-error"><?= e($profileErrors['full_name'] ?? '') ?></p>
                    </div>
                    <div class="field">
                        <label for="ac_phone">Mobile number</label>
                        <input type="tel" id="ac_phone" name="phone" value="<?= e($old['phone']) ?>" <?= isset($profileErrors['phone']) ? 'aria-invalid="true"' : '' ?>>
                        <p class="field-error"><?= e($profileErrors['phone'] ?? '') ?></p>
                    </div>
                    <p class="hint">Email: <?= e($me['email']) ?></p>
                    <?php if ($me['role'] === 'vendor'): ?><p class="hint">Store: <?= e($me['store_name']) ?> · <?= e(account_status_label($me['status'])) ?></p><?php endif; ?>
                    <button class="btn" type="submit">Save profile</button>
                </form>
            </div>

            <div class="box">
                <h2>Change password</h2>
                <form method="post" action="<?= BASE_URL ?>/account" novalidate>
                    <input type="hidden" name="csrf" value="<?= $csrf ?>">
                    <input type="hidden" name="form" value="password">
                    <?php foreach ([['current_password', 'Current password', 'current-password'], ['new_password', 'New password', 'new-password'], ['confirm_password', 'Confirm new password', 'new-password']] as $f): ?>
                        <div class="field">
                            <label for="ac_<?= $f[0] ?>"><?= $f[1] ?></label>
                            <input type="password" id="ac_<?= $f[0] ?>" name="<?= $f[0] ?>" autocomplete="<?= $f[2] ?>" <?= isset($passwordErrors[$f[0]]) ? 'aria-invalid="true"' : '' ?>>
                            <p class="field-error"><?= e($passwordErrors[$f[0]] ?? '') ?></p>
                        </div>
                    <?php endforeach; ?>
                    <button class="btn" type="submit">Change password</button>
                </form>
            </div>
        </div>

        <h2>Recent orders</h2>
        <?php if (!$orders): ?>
            <p class="empty">No orders yet.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Order</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th><th><span class="sr">Details</span></th></tr></thead>
                    <tbody>
                    <?php foreach ($orders as $o): ?>
                        <tr><td><strong><?= e($o['order_no']) ?></strong></td><td><?= e(fmt_date($o['created_at'])) ?></td>
                            <td><?= (int)$o['item_count'] ?></td><td><?= money($o['total']) ?></td>
                            <td><span class="pill pill-<?= e($o['status']) ?>"><?= e(status_label($o['status'])) ?></span></td>
                            <td><a class="link-btn" href="<?= BASE_URL ?>/order/view/<?= e($o['order_no']) ?>">View</a></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="after-table"><a class="btn btn-ghost" href="<?= BASE_URL ?>/order/history">All orders</a></p>
        <?php endif; ?>
    </div>
</section>
