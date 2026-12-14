<section class="section">
    <div class="wrap console">
        <?php $panel = 'vendor'; $here = 'dashboard'; require APP_PATH . '/views/partials/panel_nav.php'; ?>
        <div class="console-main">
            <div class="console-head">
                <div><h1><?= $allVendors ? 'All vendors' : 'Store overview' ?></h1><p class="sub"><?= $allVendors ? 'Sales from every vendor on the marketplace.' : 'How your store is doing.' ?></p></div>
                <?php if (can_sell($_SESSION['user']['role'])): ?><a class="btn" href="<?= BASE_URL ?>/sell">Sell a product</a><?php endif; ?>
            </div>
            <?php require APP_PATH . '/views/partials/dashboard_stats.php'; ?>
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
            <?php $linkOrders = false; require APP_PATH . '/views/partials/vendor_orders.php'; ?>
        </div>
    </div>
</section>
