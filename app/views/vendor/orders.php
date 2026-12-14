<section class="section">
    <div class="wrap console">
        <?php $panel = 'vendor'; $here = 'orders'; require APP_PATH . '/views/partials/panel_nav.php'; ?>
        <div class="console-main">
            <div class="console-head"><div><h1>Store orders</h1><p class="sub">Orders that include your products. Econsave staff pack and deliver them.</p></div></div>
            <?php $linkOrders = true; require APP_PATH . '/views/partials/vendor_orders.php'; ?>
        </div>
    </div>
</section>
