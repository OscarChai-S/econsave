<section class="section">
    <div class="wrap console">
        <?php $panel = 'vendor'; $here = 'products'; require APP_PATH . '/views/partials/panel_nav.php'; ?>
        <div class="console-main">
            <div class="console-head"><h1>My products</h1><?php if (can_sell($_SESSION['user']['role'])): ?><a class="btn" href="<?= BASE_URL ?>/sell">Add product</a><?php endif; ?></div>
            <?php if (!$products): ?>
                <div class="box empty-box"><p><?= can_sell($_SESSION['user']['role']) ? 'No products yet. List your first one.' : 'No vendor products yet.' ?></p><?php if (can_sell($_SESSION['user']['role'])): ?><a class="btn" href="<?= BASE_URL ?>/sell">Sell a product</a><?php endif; ?></div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Product</th><th>Price</th><th>Stock</th><th>Status</th><th><span class="sr">Actions</span></th></tr></thead>
                        <tbody>
                        <?php foreach ($products as $p): ?>
                            <tr>
                                <td><div class="item-cell"><span class="thumb" aria-hidden="true"><?= product_visual($p) ?></span>
                                    <span><?= e($p['name']) ?><?php if (!empty($p['vendor_store'])): ?><br><small><?= e($p['vendor_store']) ?></small><?php endif; ?>
                                    <?php if ($p['status'] === 'rejected' && !empty($p['review_note'])): ?><br><small class="few">Not approved: <?= e($p['review_note']) ?></small><?php endif; ?></span></div></td>
                                <td><?= money($p['price']) ?> <small><?= e($p['unit']) ?></small></td>
                                <td><?= (int)$p['stock'] ?><?php if ((int)$p['stock'] < LOW_STOCK): ?> <span class="low-text">Low</span><?php endif; ?></td>
                                <td><span class="pill pill-<?= e($p['status']) ?>"><?= e(product_status_label($p['status'])) ?></span></td>
                                <td>
                                    <?php if ($_SESSION['user']['role'] === 'vendor'): ?>
                                        <a class="link-btn" href="<?= BASE_URL ?>/sell/edit/<?= (int)$p['id'] ?>">Edit</a>
                                    <?php else: ?>
                                        <span class="hint">Edited by vendor</span>
                                    <?php endif; ?>
                                    <form method="post" action="<?= BASE_URL ?>/<?= $_SESSION['user']['role'] === 'admin' ? 'admin/product_archive' : 'sell/archive' ?>" class="inline" onsubmit="return confirm('Remove this product from the shop?');">
                                        <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                        <input type="hidden" name="back" value="<?= e(current_path()) ?>">
                                        <button type="submit" class="link-btn danger">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
