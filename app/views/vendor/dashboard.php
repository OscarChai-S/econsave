<section class="section">
    <div class="wrap console">
        <?php $panel = 'vendor'; $here = 'dashboard'; require APP_PATH . '/views/partials/panel_nav.php'; ?>
        <div class="console-main">
            <div class="console-head">
                <div><h1><?= $allVendors ? 'All vendors' : 'Store overview' ?></h1><p class="sub"><?= $allVendors ? 'Sales from every vendor on the marketplace.' : 'How your store is doing.' ?></p></div>
                <?php if (can_sell($_SESSION['user']['role'])): ?><a class="btn" href="<?= BASE_URL ?>/sell">Sell a product</a><?php endif; ?>
            </div>
            <div class="stats">
                <?php foreach ($stats as $label => $value): ?>
                    <div class="stat"><span><?= e($label) ?></span><strong><?= e($value) ?></strong></div>
                <?php endforeach; ?>
            </div>
            <div class="two-col">
                <div class="box"><h2>Sales, last 7 days (RM)</h2><?php require APP_PATH . '/views/partials/bars.php'; ?></div>
                <div class="box">
                    <h2>Best sellers</h2>
                    <?php if (!$top): ?><p class="empty">Nothing sold yet.</p><?php endif; ?>
                    <?php foreach ($top as $t): ?>
                        <div class="row-item"><span><?= e($t['name']) ?></span><span><strong><?= (int)$t['sold'] ?></strong> sold</span></div>
                    <?php endforeach; ?>
                </div>
            </div>
            <h2>Latest orders</h2>
            <?php if (!$orders): ?>
                <p class="empty">No orders yet.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Items</th><th>Your total</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($orders as $o): ?>
                            <tr><td><strong><?= e($o['order_no']) ?></strong></td><td><?= e($o['customer']) ?></td><td><?= e(fmt_date($o['created_at'])) ?></td>
                                <td><?= (int)$o['item_count'] ?></td><td><?= money($o['vendor_total']) ?></td>
                                <td><span class="pill pill-<?= e($o['status']) ?>"><?= e(status_label($o['status'])) ?></span></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
