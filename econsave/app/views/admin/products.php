<section class="section">
    <div class="wrap console">
        <?php $panel = 'admin'; $here = 'products'; require APP_PATH . '/views/partials/panel_nav.php'; ?>
        <div class="console-main">
            <div class="console-head"><h1>Products</h1><a class="btn" href="<?= BASE_URL ?>/sell">Add product</a></div>

            <form method="get" action="<?= BASE_URL ?>/admin/products" class="search-bar" role="search" data-live="#product-results">
                <label class="sr" for="product-q">Search products</label>
                <input type="search" id="product-q" name="q" value="<?= e($q) ?>" placeholder="Search by product name" autocomplete="off">
                <button class="btn" type="submit">Search</button>
            </form>

            <div id="product-results">
            <?php if (!$products): ?>
                <div class="box empty-box"><p>No products match that search.</p></div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Product</th><th>Sold by</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th><span class="sr">Actions</span></th></tr></thead>
                        <tbody>
                        <?php foreach ($products as $p): ?>
                            <tr>
                                <td><div class="item-cell"><span class="thumb" aria-hidden="true"><?= product_visual($p) ?></span><?= e($p['name']) ?></div></td>
                                <td><?= e($p['vendor_store'] ?: 'Econsave') ?></td>
                                <td><?= e($p['category_name']) ?></td>
                                <td><?= money($p['price']) ?></td>
                                <td><?= (int)$p['stock'] ?></td>
                                <td><span class="pill pill-<?= e($p['status']) ?>"><?= e(product_status_label($p['status'])) ?></span></td>
                                <td>
                                    <div class="actions">
                                        <?php if ($p['vendor_id'] === null): ?>
                                            <a class="btn-outline" href="<?= BASE_URL ?>/sell/edit/<?= (int)$p['id'] ?>">Edit</a>
                                        <?php else: ?>
                                            <span class="hint">Edited by vendor</span>
                                        <?php endif; ?>
                                        <?php if ($p['status'] !== 'archived'): ?>
                                            <form method="post" action="<?= BASE_URL ?>/sell/archive" class="inline" onsubmit="return confirm('Remove this product from the shop?');">
                                                <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                                <input type="hidden" name="back" value="<?= e(current_path()) ?>">
                                                <button type="submit" class="btn-outline danger">Remove</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            </div>
        </div>
    </div>
</section>
