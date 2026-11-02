<section class="section">
    <div class="wrap console">
        <?php $panel = 'staff'; $here = 'dashboard'; require APP_PATH . '/views/partials/panel_nav.php'; ?>
        <div class="console-main">
            <div class="console-head"><div><h1>Today's desk</h1><p class="sub">Orders to prepare and stock to watch.</p></div>
                <a class="btn" href="<?= BASE_URL ?>/staff/orders">Open fulfilment board</a></div>
            <div class="stats">
                <?php foreach ($stats as $label => $value): ?>
                    <div class="stat"><span><?= e($label) ?></span><strong><?= e($value) ?></strong></div>
                <?php endforeach; ?>
            </div>
            <div class="two-col even">
                <div class="box">
                    <h2>Order queue</h2>
                    <?php if (!$queue): ?><p class="empty">All caught up.</p><?php endif; ?>
                    <?php foreach ($queue as $o): ?>
                        <div class="row-item"><span><a href="<?= BASE_URL ?>/order/view/<?= e($o['order_no']) ?>"><strong><?= e($o['order_no']) ?></strong></a>
                            <small><?= e($o['customer']) ?> · <?= (int)$o['item_count'] ?> items</small></span>
                            <span class="pill pill-<?= e($o['status']) ?>"><?= e(status_label($o['status'])) ?></span></div>
                    <?php endforeach; ?>
                </div>
                <div class="box">
                    <h2>Low stock</h2>
                    <?php if (!$low): ?><p class="empty">Everything is well stocked.</p><?php endif; ?>
                    <?php foreach ($low as $it): ?>
                        <div class="row-item"><span class="item-cell"><span class="thumb" aria-hidden="true"><?= product_visual($it) ?></span><?= e($it['name']) ?></span>
                            <span class="low-text"><?= (int)$it['stock'] === 0 ? 'Sold out' : 'Only ' . (int)$it['stock'] . ' left' ?></span></div>
                    <?php endforeach; ?>
                    <p class="after-table"><a class="link-btn" href="<?= BASE_URL ?>/staff/inventory">Open inventory</a></p>
                </div>
            </div>
        </div>
    </div>
</section>
