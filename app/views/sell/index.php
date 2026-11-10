<?php
$myRole = $me['role'];
$publishLabel = ($myRole === 'vendor') ? 'Submit for review' : ($product ? 'Save and publish' : 'Publish listing');
$editing = !empty($product);
$action = BASE_URL . ($editing ? '/sell/edit/' . (int)$product['id'] : '/sell');
?>
<section class="page-head">
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb"><a href="<?= BASE_URL . e(role_home($myRole)) ?>"><?= e(panel_name($myRole)) ?></a> / <span>Sell</span></nav>
        <h1><?= $editing ? 'Edit product' : 'Sell a product' ?></h1>
        <p class="lead">Create a listing for the Econsave marketplace. You're selling as <strong><?= e(role_label($myRole)) ?></strong>.</p>
    </div>
</section>

<section class="section">
<?php if ($blocked): ?>
    <div class="wrap">
        <div class="box empty-box">
            <h2>Your store is waiting for approval</h2>
            <p>An admin needs to approve your vendor application before you can list products. You'll be able to sell as soon as that is done.</p>
            <a class="btn" href="<?= BASE_URL ?>/vendor">Back to vendor centre</a>
        </div>
    </div>
<?php else: ?>
    <div class="wrap layout-2">
        <form method="post" action="<?= $action ?>" enctype="multipart/form-data" class="form-card" novalidate>
            <input type="hidden" name="csrf" value="<?= $csrf ?>">
            <h2>Product details</h2>
            <div class="form-grid">
                <div class="field full">
                    <label for="sl_name">Product name</label>
                    <input type="text" id="sl_name" name="name" value="<?= e($old['name']) ?>" placeholder="e.g. Organic kampung eggs" <?= err_attr($errors, 'name') ?>>
                    <p class="field-error"><?= err_text($errors, 'name') ?></p>
                </div>

                <?php if ($myRole === 'admin'): ?>
                    <div class="field full">
                        <p class="hint">Sold by Econsave. Vendor listings are created and edited by their store owners.</p>
                        <p class="field-error" role="alert"><?= err_text($errors, 'vendor_id') ?></p>
                    </div>
                <?php endif; ?>

                <div class="field">
                    <label for="sl_cat">Category</label>
                    <select id="sl_cat" name="category_id">
                        <option value="">Choose…</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int)$c['id'] ?>" <?= (int)$old['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="field-error"><?= err_text($errors, 'category_id') ?></p>
                </div>
                <div class="field">
                    <label for="sl_unit">Sold by (unit)</label>
                    <select id="sl_unit" name="unit">
                        <?php foreach ($units as $u): ?><option <?= $old['unit'] === $u ? 'selected' : '' ?>><?= e($u) ?></option><?php endforeach; ?>
                    </select>
                    <p class="field-error"><?= err_text($errors, 'unit') ?></p>
                </div>
                <div class="field">
                    <label for="sl_price">Price (RM)</label>
                    <input type="number" id="sl_price" name="price" min="0.10" step="0.01" value="<?= e($old['price']) ?>" placeholder="0.00" <?= err_attr($errors, 'price') ?>>
                    <p class="field-error"><?= err_text($errors, 'price') ?></p>
                </div>
                <div class="field">
                    <label for="sl_stock">Stock available</label>
                    <input type="number" id="sl_stock" name="stock" min="0" step="1" value="<?= e($old['stock']) ?>" placeholder="0" <?= err_attr($errors, 'stock') ?>>
                    <p class="field-error"><?= err_text($errors, 'stock') ?></p>
                </div>
                <div class="field full">
                    <label for="sl_desc">Description</label>
                    <textarea id="sl_desc" name="description" rows="4" placeholder="Where it comes from, how fresh it is, how to store it."><?= e($old['description']) ?></textarea>
                    <p class="field-error"><?= err_text($errors, 'description') ?></p>
                </div>
                <div class="field full">
                    <label for="sl_photo">Add product photos (optional)</label>
                    <input type="file" id="sl_photo" name="photos[]" multiple accept="image/jpeg,image/png,image/webp" <?= err_attr($errors, 'photo') ?>>
                    <input type="hidden" name="images_revision" value="<?= e(product_images_revision($images)) ?>">
                    <p class="hint">Up to six photos per product. JPG, PNG or WebP, 2 MB each, up to 6,000 pixels per side and 24 megapixels. The cover appears in the shop; remaining photos follow their position.</p>
                    <p class="field-error"><?= err_text($errors, 'photo') ?></p>
                    <?php if ($images): ?>
                        <fieldset><legend>Current product photos</legend><div class="image-editor">
                        <?php foreach ($images as $position => $photo): ?>
                            <div>
                                <img src="<?= BASE_URL ?>/uploads/products/<?= e(rawurlencode(basename($photo['filename']))) ?>" width="120" height="90" alt="Product photo <?= $position + 1 ?>">
                                <label><input type="radio" name="cover_image" value="<?= e($photo['filename']) ?>" <?= $position === 0 ? 'checked' : '' ?>> Cover</label>
                                <label>Position <input type="number" name="image_order[<?= e($photo['filename']) ?>]" value="<?= $position ?>" min="0" max="99" step="1"></label>
                                <label><input type="checkbox" name="remove_images[]" value="<?= e($photo['filename']) ?>"> Remove</label>
                            </div>
                        <?php endforeach; ?>
                        </div></fieldset>
                    <?php endif; ?>
                </div>
                <?php foreach (['brand' => 'Brand', 'origin' => 'Country or region of origin', 'ingredients' => 'Ingredients and allergens', 'storage' => 'Storage instructions'] as $key => $label): ?>
                    <div class="field full">
                        <label for="sl_<?= $key ?>"><?= $label ?> (optional)</label>
                        <textarea id="sl_<?= $key ?>" name="<?= $key ?>" rows="<?= in_array($key, ['brand', 'origin'], true) ? 1 : 3 ?>" maxlength="<?= ['brand' => 80, 'origin' => 100, 'ingredients' => 1000, 'storage' => 500][$key] ?>" <?= err_attr($errors, $key) ?>><?= e($old[$key] ?? '') ?></textarea>
                        <p class="field-error"><?= err_text($errors, $key) ?></p>
                    </div>
                <?php endforeach; ?>
                <p class="hint full">Use the actual packaging or supplier information. Do not guess dietary, environmental or origin claims.</p>
            </div>
            <div class="row">
                <button type="submit" name="action" value="publish" class="btn"><?= $publishLabel ?></button>
                <button type="submit" name="action" value="draft" class="btn btn-ghost">Save as draft</button>
            </div>
        </form>

        <aside>
            <?php if ($editing): ?>
                <div class="box">
                    <h2>Current photo</h2>
                    <div class="current-photo"><?= product_visual($product) ?></div>
                </div>
            <?php endif; ?>
            <?php if ($editing && $product['status'] === 'rejected' && !empty($product['review_note'])): ?>
                <div class="box review-note">
                    <h2>Not approved</h2>
                    <p><?= e($product['review_note']) ?></p>
                    <p class="hint">Fix this and submit it again.</p>
                </div>
            <?php endif; ?>
            <div class="box tips">
                <h2>Listing tips</h2>
                <ul>
                    <li>Use a bright, clear photo.</li>
                    <li>Mention where it was grown or made.</li>
                    <li>Say how long it stays fresh.</li>
                    <li>Drafts are hidden from shoppers until you publish.</li>
                    <?php if ($myRole === 'vendor'): ?><li>Staff check new listings and changes to product information before they go on sale. Stock-only updates do not require review.</li><?php endif; ?>
                </ul>
            </div>
        </aside>
    </div>

    <div class="wrap">
        <h2 class="related-title">Recent listings</h2>
        <?php if (!$listings): ?>
            <p class="empty">No listings yet.</p>
        <?php else: ?>
            <div class="table-wrap sell-recent-table">
                <table class="table">
                    <thead><tr><th>Product</th><th>Price</th><th>Stock</th><th>Status</th><th><span class="sr">Actions</span></th></tr></thead>
                    <tbody>
                    <?php foreach ($listings as $p): ?>
                        <tr>
                            <td><div class="item-cell"><span class="thumb" aria-hidden="true"><?= product_visual($p) ?></span><?= e($p['name']) ?></div></td>
                            <td><?= money($p['price']) ?></td>
                            <td><?= (int)$p['stock'] ?></td>
                            <td><span class="pill pill-<?= e($p['status']) ?>"><?= e(product_status_label($p['status'])) ?></span></td>
                            <td><a class="link-btn" href="<?= BASE_URL ?>/sell/edit/<?= (int)$p['id'] ?>">Edit</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
</section>
