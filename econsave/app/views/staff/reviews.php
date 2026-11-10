<section class="section">
    <div class="wrap console">
        <?php $panel = 'staff'; $here = 'reviews'; require APP_PATH . '/views/partials/panel_nav.php'; ?>
        <div class="console-main">
            <div class="console-head"><div><h1>Listing approval</h1>
                <p class="sub">Review vendors' new listings and changes to product information before they go on sale.</p></div></div>

            <?php if (!$products): ?>
                <div class="box empty-box"><p>Nothing is waiting for review. Nice work.</p></div>
            <?php endif; ?>

            <?php foreach ($products as $p): ?>
                <article class="box review-card">
                    <div class="review-photo"><?= product_visual($p) ?></div>
                    <div class="review-info">
                        <h2><?= e($p['name']) ?></h2>
                        <p class="price"><?= money($p['price']) ?> <small><?= e($p['unit']) ?></small> · <?= (int)$p['stock'] ?> in stock</p>
                        <p><small>Vendor</small> <strong><?= e($p['vendor_store'] ?: 'Econsave') ?></strong> ·
                           <small>Category</small> <strong><?= e($p['category_name']) ?></strong> ·
                           <small>Sent</small> <?= e(fmt_date($p['created_at'])) ?></p>
                        <?php if ($p['description'] !== ''): ?><p><?= nl2br(e($p['description'])) ?></p><?php endif; ?>
                        <?php if (!empty($p['brand']) || !empty($p['origin']) || !empty($p['ingredients']) || !empty($p['storage'])): ?>
                            <dl class="product-facts">
                                <?php foreach (['brand' => 'Brand', 'origin' => 'Origin', 'ingredients' => 'Ingredients and allergens', 'storage' => 'Storage'] as $key => $label): ?>
                                    <?php if (!empty($p[$key])): ?><div><dt><?= $label ?></dt><dd><?= nl2br(e($p[$key])) ?></dd></div><?php endif; ?>
                                <?php endforeach; ?>
                            </dl>
                        <?php endif; ?>
                    </div>
                    <div class="review-actions">
                        <form method="post" action="<?= BASE_URL ?>/staff/review">
                            <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                            <input type="hidden" name="decision" value="approve">
                            <button class="btn" type="submit">Approve</button>
                        </form>
                        <button class="btn btn-ghost" type="button" data-reason-open data-url="<?= BASE_URL ?>/staff/review"
                                data-id="<?= (int)$p['id'] ?>" data-field="decision" data-value="reject"
                                data-title="Reject <?= e($p['name']) ?>" data-sub="The vendor will see your reason on their products page."
                                data-confirm="Reject product">Reject</button>
                    </div>
                </article>
            <?php endforeach; ?>

            <?php require APP_PATH . '/views/partials/reason_dialog.php'; ?>
        </div>
    </div>
</section>
