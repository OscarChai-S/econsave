<section class="section">
    <div class="wrap console">
        <?php $panel = 'vendor'; $here = 'orders'; require APP_PATH . '/views/partials/panel_nav.php'; ?>
        <div class="console-main">
            <div class="console-head"><div><h1>Store orders</h1><p class="sub">Orders that include your products. Econsave staff pack and deliver them.</p></div></div>
            <?php if (!$orders): ?>
                <p class="empty">No orders yet.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Items</th><th>Your total</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($orders as $o): ?>
                            <tr><td><a href="<?= BASE_URL ?>/vendor/order/<?= e(rawurlencode($o['order_no'])) ?>"><strong><?= e($o['order_no']) ?></strong></a></td><td><?= e($o['customer']) ?></td><td><?= e(fmt_date($o['created_at'])) ?></td>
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
