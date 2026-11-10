<section class="section">
    <div class="wrap console">
        <?php $panel = 'admin'; $here = 'dashboard'; require APP_PATH . '/views/partials/panel_nav.php'; ?>
        <div class="console-main">
            <div class="console-head"><div><h1>Dashboard</h1><p class="sub">The whole marketplace at a glance.</p></div></div>
            <p><a href="<?= BASE_URL ?>/admin/customer_reviews">Moderate customer reviews</a><?php if (MAIL_MODE === 'local' && APP_ENVIRONMENT === 'development' && mail_local_request()): ?> · <a href="<?= BASE_URL ?>/admin/outbox">Test email capture</a><?php endif; ?></p>
            <div class="stats">
                <?php foreach ($stats as $label => $value): ?>
                    <div class="stat"><span><?= e($label) ?></span><strong><?= e($value) ?></strong></div>
                <?php endforeach; ?>
            </div>
            <div class="two-col">
                <div class="box"><h2>Marketplace sales, last 7 days (RM)</h2><?php require APP_PATH . '/views/partials/bars.php'; ?></div>
                <div class="box">
                    <h2>Vendor applications</h2>
                    <?php if (!$pending): ?><p class="empty">No applications waiting.</p><?php endif; ?>
                    <?php foreach ($pending as $v): ?>
                        <div class="row-item"><span><strong><?= e($v['store_name']) ?></strong><br><small>Applied <?= e(fmt_date($v['created_at'])) ?></small></span>
                            <div class="actions">
                                <a class="btn-outline" href="<?= BASE_URL ?>/admin/vendor_application/<?= (int)$v['id'] ?>">Review application</a>
                            </div></div>
                    <?php endforeach; ?>
                </div>
            </div>
            <h2>Recent orders</h2>
            <?php if (!$orders): ?>
                <p class="empty">No orders yet.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Total</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($orders as $o): ?>
                            <tr><td><a href="<?= BASE_URL ?>/order/view/<?= e($o['order_no']) ?>"><strong><?= e($o['order_no']) ?></strong></a></td>
                                <td><?= e($o['customer']) ?></td><td><?= e(fmt_date($o['created_at'])) ?></td><td><?= money($o['total']) ?></td>
                                <td><span class="pill pill-<?= e($o['status']) ?>"><?= e(status_label($o['status'])) ?></span></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <?php require APP_PATH . '/views/partials/reason_dialog.php'; ?>
        </div>
    </div>
</section>
