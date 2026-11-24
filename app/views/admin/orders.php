<?php
$orderPagePath = function ($number) use ($q) {
    $query = $number > 1 ? ['page' => $number] : [];
    if ($q !== '') $query['q'] = $q;
    return '/admin/orders' . ($query ? '?' . http_build_query($query) : '');
};
$orderBackPath = $orderPagePath($page);
?>
<section class="section">
    <div class="wrap console">
        <?php $panel = 'admin'; $here = 'orders'; require APP_PATH . '/views/partials/panel_nav.php'; ?>
        <div class="console-main">
            <div class="console-head"><h1>Orders</h1></div>

            <form method="get" action="<?= BASE_URL ?>/admin/orders" class="search-bar" role="search" data-live="#order-results">
                <label class="sr" for="order-q">Search orders</label>
                <input type="search" id="order-q" name="q" value="<?= e($q) ?>" placeholder="Search by order number or customer" autocomplete="off">
                <button class="btn" type="submit">Search</button>
            </form>

            <div id="order-results">
            <?php if (!$orders): ?>
                <div class="box empty-box"><p><?= $q !== '' ? 'No orders match that search.' : 'No orders yet.' ?></p></div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($orders as $o): ?>
                            <tr>
                                <td><a href="<?= BASE_URL ?>/order/view/<?= e($o['order_no']) ?>"><strong><?= e($o['order_no']) ?></strong></a></td>
                                <td><?= e($o['customer']) ?></td><td><?= e(fmt_date($o['created_at'])) ?></td>
                                <td><?= (int)$o['item_count'] ?></td><td><?= money($o['total']) ?></td>
                                <td>
                                    <?php if ($o['status'] === 'cancelled'): ?>
                                        <span class="pill pill-cancelled">Cancelled</span>
                                    <?php else: ?>
                                        <form method="post" action="<?= BASE_URL ?>/admin/order_status" class="inline-row">
                                            <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
                                            <input type="hidden" name="back" value="<?= e($orderBackPath) ?>">
                                            <label class="sr" for="os_<?= (int)$o['id'] ?>">Status for <?= e($o['order_no']) ?></label>
                                            <select class="select" id="os_<?= (int)$o['id'] ?>" name="status">
                                                <?php foreach (order_statuses() as $s): ?>
                                                    <option value="<?= $s ?>" <?= $o['status'] === $s ? 'selected' : '' ?>><?= e(status_label($s)) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="btn-outline">Save</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="hint">Cancelling an order puts its items back in stock. A cancelled order cannot be reopened.</p>
            <?php endif; ?>
            <?php if ($pages > 1): ?>
                <nav class="pagination" aria-label="Order pages">
                    <?php if ($page > 1): ?><a href="<?= e(BASE_URL . $orderPagePath($page - 1)) ?>">Previous</a><?php endif; ?>
                    <span class="inline-row" aria-current="page">Page <?= $page ?> of <?= $pages ?></span>
                    <?php if ($page < $pages): ?><a href="<?= e(BASE_URL . $orderPagePath($page + 1)) ?>">Next</a><?php endif; ?>
                </nav>
            <?php endif; ?>
            </div>
        </div>
    </div>
</section>
