<section class="section">
    <div class="wrap console">
        <?php $panel = 'staff'; $here = 'inventory'; require APP_PATH . '/views/partials/panel_nav.php'; ?>
        <div class="console-main">
            <div class="console-head"><h1>Inventory</h1>
                <?php if (can_sell($_SESSION['user']['role'])): ?><a class="btn" href="<?= BASE_URL ?>/sell">Add product</a><?php endif; ?></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Product</th><th>Sold by</th><th>Stock level</th><th>On hand</th><th>Set stock</th></tr></thead>
                    <tbody>
                    <?php foreach ($items as $it): $isLow = ((int)$it['stock'] < LOW_STOCK); ?>
                        <tr>
                            <td><div class="item-cell"><span class="thumb" aria-hidden="true"><?= product_visual($it) ?></span><?= e($it['name']) ?></div></td>
                            <td><?= e($it['vendor_store'] ?: 'Econsave') ?></td>
                            <td><div class="meter <?= $isLow ? 'low' : '' ?>"><i style="width: <?= min(100, round($it['stock'] / 60 * 100)) ?>%"></i></div></td>
                            <td><?= (int)$it['stock'] ?> <?php if ($isLow): ?><span class="low-text">Low</span><?php endif; ?></td>
                            <td>
                                <form method="post" action="<?= BASE_URL ?>/staff/restock" class="inline-row">
                                    <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                                    <input type="hidden" name="back" value="<?= e(current_path()) ?>">
                                    <label class="sr" for="st_<?= (int)$it['id'] ?>">Stock for <?= e($it['name']) ?></label>
                                    <input class="qty-input" type="number" id="st_<?= (int)$it['id'] ?>" name="stock" min="0" max="99999" value="<?= (int)$it['stock'] ?>">
                                    <button type="submit" class="link-btn">Save</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
