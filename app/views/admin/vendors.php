<section class="section">
    <div class="wrap console">
        <?php $panel = 'admin'; $here = 'vendors'; require APP_PATH . '/views/partials/panel_nav.php'; ?>
        <div class="console-main">
            <div class="console-head"><div><h1>Vendors</h1><p class="sub">Manage existing accounts. Pending accounts here are legacy registrations awaiting review.</p></div><a class="btn" href="<?= BASE_URL ?>/admin/vendor_applications">Review new applications</a></div>
            <?php if (!$vendors): ?>
                <div class="box empty-box"><p>No vendors have signed up yet.</p></div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table users-table">
                        <thead><tr><th>Store</th><th>SSM no.</th><th>Products</th><th>Applied</th><th>Status</th><th><span class="sr">Actions</span></th></tr></thead>
                        <tbody>
                        <?php foreach ($vendors as $v): ?>
                            <tr>
                                <td><div class="user-cell"><span class="avatar small" aria-hidden="true"><?= e(initial_of($v['store_name'])) ?></span>
                                    <div><strong><?= e($v['store_name']) ?></strong><small><?= e($v['full_name']) ?> · <?= e($v['username']) ?></small></div></div></td>
                                <td><?= e($v['business_reg_no']) ?></td>
                                <td><?= (int)$v['product_count'] ?></td>
                                <td><?= e(fmt_date($v['created_at'])) ?></td>
                                <td>
                                    <span class="pill pill-<?= e(account_status_class($v['status'])) ?>"><?= e(account_status_label($v['status'])) ?></span>
                                    <?php if ($v['status'] === 'suspended' && !empty($v['suspend_reason'])): ?><small class="reason">“<?= e($v['suspend_reason']) ?>”</small><?php endif; ?>
                                </td>
                                <td>
                                    <div class="actions">
                                    <?php if ($v['status'] === 'pending'): ?>
                                        <form method="post" action="<?= BASE_URL ?>/admin/vendor_status" class="inline">
                                            <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
                                            <button class="btn-outline" name="action" value="approve">Approve</button>
                                        </form>
                                        <button type="button" class="btn-outline danger" data-reason-open data-url="<?= BASE_URL ?>/admin/vendor_status"
                                                data-id="<?= (int)$v['id'] ?>" data-field="action" data-value="reject"
                                                data-title="Reject <?= e($v['store_name']) ?>" data-sub="The vendor will see your reason when they try to log in."
                                                data-confirm="Reject application">Reject</button>
                                    <?php elseif ($v['status'] === 'active'): ?>
                                        <button type="button" class="btn-outline danger" data-reason-open data-url="<?= BASE_URL ?>/admin/vendor_status"
                                                data-id="<?= (int)$v['id'] ?>" data-field="action" data-value="suspend"
                                                data-title="Suspend <?= e($v['store_name']) ?>" data-sub="They are logged out straight away and will see your reason when they try to log in."
                                                data-confirm="Suspend vendor">Suspend</button>
                                    <?php else: ?>
                                        <form method="post" action="<?= BASE_URL ?>/admin/vendor_status" class="inline">
                                            <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
                                            <button class="btn-outline" name="action" value="reactivate">Reactivate</button>
                                        </form>
                                    <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <?php require APP_PATH . '/views/partials/reason_dialog.php'; ?>
        </div>
    </div>
</section>
