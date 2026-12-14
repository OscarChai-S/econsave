<?php if (!$orders): ?>
    <p class="empty">No orders yet.</p>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Items</th><th>Your total</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td>
                        <?php if ($linkOrders): ?>
                            <a href="<?= BASE_URL ?>/vendor/order/<?= e(rawurlencode($o['order_no'])) ?>"><strong><?= e($o['order_no']) ?></strong></a>
                        <?php else: ?>
                            <strong><?= e($o['order_no']) ?></strong>
                        <?php endif; ?>
                    </td>
                    <td><?= e($o['customer']) ?></td>
                    <td><?= e(fmt_date($o['created_at'])) ?></td>
                    <td><?= (int)$o['item_count'] ?></td>
                    <td><?= money($o['vendor_total']) ?></td>
                    <td><span class="pill pill-<?= e($o['status']) ?>"><?= e(status_label($o['status'])) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
