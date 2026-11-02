<?php $nextLabel = ['pending' => 'Start packing', 'packing' => 'Send out for delivery', 'shipped' => 'Mark delivered']; ?>
<section class="section">
    <div class="wrap console">
        <?php $panel = 'staff'; $here = 'orders'; require APP_PATH . '/views/partials/panel_nav.php'; ?>
        <div class="console-main">
            <div class="console-head"><h1>Fulfilment board</h1></div>
            <div class="kanban">
                <?php foreach ($board as $name => $col): ?>
                    <section class="kcol" aria-label="<?= e($name) ?>">
                        <h2><?= e($name) ?> <span class="count"><?= count($col['orders']) ?></span></h2>
                        <?php if (!$col['orders']): ?><p class="empty">Nothing here.</p><?php endif; ?>
                        <?php foreach ($col['orders'] as $o): ?>
                            <article class="kcard">
                                <a href="<?= BASE_URL ?>/order/view/<?= e($o['order_no']) ?>"><strong><?= e($o['order_no']) ?></strong></a>
                                <p><?= e($o['customer']) ?> · <?= (int)$o['item_count'] ?> items</p>
                                <small><?= e($o['delivery_slot']) ?></small>
                                <form method="post" action="<?= BASE_URL ?>/staff/advance">
                                    <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
                                    <button type="submit" class="link-btn"><?= e($nextLabel[$col['status']]) ?></button>
                                </form>
                            </article>
                        <?php endforeach; ?>
                    </section>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
