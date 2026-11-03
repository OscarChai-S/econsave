<section class="section">
    <div class="wrap console">
        <?php $panel = 'vendor'; $here = 'orders'; require APP_PATH . '/views/partials/panel_nav.php'; ?>
        <div class="console-main">
            <nav class="crumbs" aria-label="Breadcrumb"><a href="<?= BASE_URL ?>/vendor/orders">Store orders</a> / <?= e($order['order_no']) ?></nav>
            <h1>Order <?= e($order['order_no']) ?></h1>
            <p><?= e(fmt_date($order['created_at'])) ?> · <span class="pill pill-<?= e($order['status']) ?>"><?= e(status_label($order['status'])) ?></span></p>
            <p>Items supplied by <?= vendor_scope() === 'vendors' ? 'vendors' : 'your store' ?>. Econsave staff handle packing and delivery.</p>
            <div class="table-wrap"><table class="table"><caption class="sr">Items supplied for this order</caption><thead><tr><th>Product</th><th>Unit price</th><th>Quantity</th><th>Total</th></tr></thead><tbody>
                <?php $total = 0; foreach ($items as $item): $line = $item['price'] * $item['qty']; $total += $line; ?>
                    <tr><td><?= e($item['name']) ?></td><td><?= money($item['price']) ?></td><td><?= (int)$item['qty'] ?></td><td><?= money($line) ?></td></tr>
                <?php endforeach; ?>
            </tbody></table></div>
            <p><strong>Supplied items total: <?= money($total) ?></strong></p>
        </div>
    </div>
</section>
