<section class="section">
    <div class="wrap console">
        <?php $panel = 'staff'; $here = 'inventory'; require APP_PATH . '/views/partials/panel_nav.php'; ?>
        <div class="console-main">
            <div class="console-head"><h1>Inventory</h1>
                <?php if (can_sell($_SESSION['user']['role'])): ?><a class="btn" href="<?= BASE_URL ?>/sell">Add product</a><?php endif; ?></div>
            <p class="hint" id="stock-adjustment-help">Add received stock or remove damaged or missing units. Enter a whole number from 1 to 99,999 to adjust; the current total is calculated for you.</p>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Product</th><th>Sold by</th><th>Stock level</th><th>On hand</th><th>Adjust stock</th></tr></thead>
                    <tbody>
                    <?php foreach ($items as $it): $isLow = ((int)$it['stock'] < LOW_STOCK); ?>
                        <tr>
                            <td><div class="item-cell"><span class="thumb" aria-hidden="true"><?= product_visual($it) ?></span><?= e($it['name']) ?></div></td>
                            <td><?= e($it['vendor_store'] ?: 'Econsave') ?></td>
                            <td><div class="meter <?= $isLow ? 'low' : '' ?>"><i style="width: <?= min(100, round($it['stock'] / 60 * 100)) ?>%"></i></div></td>
                            <td><?= (int)$it['stock'] ?> <?php if ($isLow): ?><span class="low-text">Low</span><?php endif; ?></td>
                            <td>
                                <form method="post" action="<?= BASE_URL ?>/staff/restock" class="stock-adjustment">
                                    <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                                    <input type="hidden" name="back" value="<?= e(current_path()) ?>">
                                    <label class="sr" for="st_direction_<?= (int)$it['id'] ?>">Adjustment for <?= e($it['name']) ?></label>
                                    <select id="st_direction_<?= (int)$it['id'] ?>" name="direction" required>
                                        <option value="add">Add stock</option>
                                        <option value="remove">Remove stock</option>
                                    </select>
                                    <label class="sr" for="st_<?= (int)$it['id'] ?>">Units to adjust for <?= e($it['name']) ?></label>
                                    <input class="qty-input" type="number" id="st_<?= (int)$it['id'] ?>" name="quantity" min="1" max="99999" step="1" inputmode="numeric" placeholder="Units" aria-describedby="stock-adjustment-help" required>
                                    <button type="submit" class="btn-small">Apply</button>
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
