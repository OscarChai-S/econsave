<section class="section">
    <div class="wrap console">
        <?php $panel = 'admin'; $here = 'products'; require APP_PATH . '/views/partials/panel_nav.php'; ?>
        <div class="console-main">
            <nav class="crumbs" aria-label="Breadcrumb"><a href="<?= BASE_URL ?>/admin/products">Products</a> / <span>Product details</span></nav>
            <div class="console-head detail-heading">
                <div>
                    <h1><?= e($product['name']) ?></h1>
                    <p class="sub">Product #<?= (int)$product['id'] ?></p>
                </div>
                <span class="pill pill-<?= e($product['status']) ?>"><?= e(product_status_label($product['status'])) ?></span>
            </div>

            <div class="two-col even">
                <section class="box member-details">
                    <h2>Listing information</h2>
                    <dl>
                        <dt>Sold by</dt>
                        <dd>
                            <?php if ($product['vendor_id'] === null): ?>
                                Econsave
                            <?php else: ?>
                                <a href="<?= BASE_URL ?>/admin/user/<?= (int)$product['vendor_id'] ?>"><?= e($product['vendor_store'] ?: 'Vendor #' . (int)$product['vendor_id']) ?></a>
                            <?php endif; ?>
                        </dd>
                        <dt>Category</dt><dd><?= e($product['category_name']) ?></dd>
                        <dt>Price</dt><dd><?= money($product['price']) ?> <?= e($product['unit']) ?></dd>
                        <dt>Stock</dt><dd><?= (int)$product['stock'] ?></dd>
                        <dt>Added</dt><dd><?= e(fmt_date($product['created_at'])) ?></dd>
                        <?php foreach (['description' => 'Description', 'brand' => 'Brand', 'origin' => 'Origin', 'ingredients' => 'Ingredients', 'storage' => 'Storage', 'review_note' => 'Review note'] as $field => $label): ?>
                            <?php if (($product[$field] ?? '') !== ''): ?>
                                <dt><?= e($label) ?></dt><dd><?= nl2br(e($product[$field])) ?></dd>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </dl>
                </section>

                <section class="box product-gallery admin-product-gallery">
                    <h2>Product photos</h2>
                    <?php if (!$images): ?>
                        <p class="empty">No photos have been added.</p>
                    <?php else: ?>
                        <div class="detail-img" data-gallery-main>
                            <img src="<?= BASE_URL ?>/uploads/products/<?= e(rawurlencode(basename($images[0]['filename']))) ?>" alt="<?= e($product['name']) ?>, photo 1" width="640" height="480">
                        </div>
                        <?php if (count($images) > 1): ?>
                            <div class="gallery-thumbnails" role="group" aria-label="Choose a product photo">
                                <?php foreach ($images as $position => $photo): ?>
                                    <?php $photoPath = BASE_URL . '/uploads/products/' . rawurlencode(basename($photo['filename'])); ?>
                                    <a href="<?= e($photoPath) ?>" data-gallery-photo aria-label="View product photo <?= $position + 1 ?>" <?= $position === 0 ? 'aria-current="true"' : '' ?>>
                                        <img src="<?= e($photoPath) ?>" alt="<?= e($product['name']) ?>, photo <?= $position + 1 ?>" width="80" height="64" loading="lazy">
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </section>
            </div>
        </div>
    </div>
</section>
