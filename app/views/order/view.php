<?php
$steps = ['pending' => 'Placed', 'packing' => 'Packing', 'shipped' => 'On the way', 'delivered' => 'Delivered'];
$keys = array_keys($steps);
$current = array_search($order['status'], $keys, true);
$orderRole = $_SESSION['user']['role'];
$orderListPath = $orderRole === 'staff' ? '/staff/orders' : ($orderRole === 'admin' ? '/admin/orders' : '/order/history');
?>
<section class="page-head">
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb"><a href="<?= BASE_URL . e($orderListPath) ?>"><?= can_buy($orderRole) ? 'My orders' : 'Orders' ?></a> / <span><?= e($order['order_no']) ?></span></nav>
        <h1>Order <?= e($order['order_no']) ?></h1>
        <p class="lead">Placed on <?= e(fmt_date($order['created_at'])) ?> · <span class="pill pill-<?= e($order['status']) ?>"><?= e(status_label($order['status'])) ?></span></p>
        <p><a class="btn btn-ghost" href="<?= BASE_URL ?>/order/document/<?= e($order['order_no']) ?>">Download order confirmation (PDF)</a></p>
        <p class="hint">Payments are simulated. This confirmation is not a paid receipt.</p>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <?php if ($order['status'] === 'cancelled'): ?>
            <div class="alert alert-error" role="status">This order was cancelled.</div>
        <?php else: ?>
            <ol class="steps" aria-label="Order progress">
                <?php foreach ($keys as $i => $key): ?>
                    <li class="<?= $i < $current ? 'done' : ($i === $current ? 'now' : '') ?>" <?= $i === $current ? 'aria-current="step"' : '' ?>><?= e($steps[$key]) ?></li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>

        <div class="layout-2">
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Item</th><th>Price</th><th>Quantity</th><th>Total</th></tr></thead>
                    <tbody>
                    <?php foreach ($items as $it): ?>
                        <tr><td><strong><?= e($it['name']) ?></strong><?php if ($order['status'] === 'delivered' && (int)$order['user_id'] === (int)$_SESSION['user']['id']): ?><br><a href="<?= BASE_URL ?>/product/detail/<?= (int)$it['product_id'] ?>#customer-reviews">Review this purchase</a><?php endif; ?></td><td><?= money($it['price']) ?></td>
                            <td><?= (int)$it['qty'] ?></td><td><?= money($it['price'] * $it['qty']) ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <aside>
                <div class="summary summary-static">
                    <h2>Summary</h2>
                    <div class="sum-row"><span>Subtotal</span><span><?= money($order['subtotal']) ?></span></div>
                    <div class="sum-row"><span>Delivery</span><span><?= $order['delivery_fee'] > 0 ? money($order['delivery_fee']) : 'Free' ?></span></div>
                    <div class="sum-row total"><span>Total</span><span><?= money($order['total']) ?></span></div>
                </div>
                <?php if ($order['status'] === 'pending' && (int)$order['user_id'] === (int)$_SESSION['user']['id']): ?>
                    <form method="post" action="<?= BASE_URL ?>/order/cancel" class="box" onsubmit="return confirm('Cancel this order?');">
                        <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="order_no" value="<?= e($order['order_no']) ?>">
                        <h2>Changed your mind?</h2>
                        <p>You can cancel while the order is still waiting to be packed.</p>
                        <button class="btn btn-ghost" type="submit">Cancel order</button>
                    </form>
                <?php endif; ?>
                <div class="box">
                    <h2>Delivery</h2>
                    <p><strong><?= e($order['ship_name']) ?></strong><br><?= e($order['ship_phone']) ?><br>
                        <?= e($order['ship_address']) ?>,<br><?= e($order['ship_postcode']) ?> <?= e($order['ship_city']) ?></p>
                    <p><small>Requested delivery</small><br><?= e($order['delivery_slot']) ?></p>
                    <p><small>Payment</small><br><?= e($methods[$order['payment_method']] ?? $order['payment_method']) ?></p>
                </div>
            </aside>
        </div>
    </div>
</section>
