<?php

function product_images_for($product) {
    if (!$product) return [];
    $rows = db_query('SELECT filename, position FROM product_images WHERE product_id = ? ORDER BY position, id', 'i', [(int)$product['id']]);
    if ($rows === false) return false;
    if (!$rows && !empty($product['image'])) return [['filename' => $product['image'], 'position' => 0]];
    return $rows;
}

function product_images_revision($images) {
    return hash('sha256', json_encode(array_column($images, 'filename')));
}

function product_images_cleanup($filenames) {
    foreach (array_unique($filenames) as $filename) {
        if (!preg_match('/^[a-f0-9]{16,32}\.(jpg|png|webp)$/D', $filename)) continue;
        $references = db_query('SELECT (SELECT COUNT(*) FROM products WHERE image = ?) + (SELECT COUNT(*) FROM product_images WHERE filename = ?) AS total', 'ss', [$filename, $filename]);
        if ($references && (int)$references[0]['total'] === 0) @unlink(dirname(APP_PATH) . '/public/uploads/products/' . $filename);
    }
}

function product_images_plan($product) {
    $images = product_images_for($product);
    if ($images === false) return [null, db_error_message()];
    $revision = product_images_revision($images);
    if (post_str('images_revision') !== '' && !hash_equals($revision, post_str('images_revision'))) return [null, 'Product photos changed in another window. Reload before editing.'];
    $existing = array_column($images, 'filename');
    $remove = $_POST['remove_images'] ?? [];
    $orders = $_POST['image_order'] ?? [];
    if (!is_array($remove) || !is_array($orders)) return [null, 'Choose photos from this product only.'];
    foreach ($remove as $filename) if (!is_string($filename)) return [null, 'Choose photos from this product only.'];
    if (array_diff($remove, $existing) || array_diff(array_keys($orders), $existing)) return [null, 'Choose photos from this product only.'];
    foreach ($orders as $position) {
        if (!is_scalar($position) || !ctype_digit((string)$position) || (int)$position > 99) return [null, 'Photo positions must be whole numbers from 0 to 99.'];
    }
    $kept = array_values(array_diff($existing, $remove));
    usort($kept, function ($first, $second) use ($orders, $existing) {
        return ((int)($orders[$first] ?? array_search($first, $existing, true)) <=> (int)($orders[$second] ?? array_search($second, $existing, true)))
            ?: (array_search($first, $existing, true) <=> array_search($second, $existing, true));
    });
    $uploads = [];
    $multiple = $_FILES['photos'] ?? null;
    if ($multiple) {
        if (!is_array($multiple['name'] ?? null) || count($multiple['name']) > 6) return [null, 'Upload at most six product photos.'];
        foreach ($multiple['name'] as $index => $name) {
            $upload = [];
            foreach (['name', 'type', 'tmp_name', 'error', 'size'] as $key) $upload[$key] = $multiple[$key][$index] ?? null;
            if ($upload['error'] !== UPLOAD_ERR_NO_FILE) $uploads[] = $upload;
        }
    }
    if (!empty($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) $uploads[] = $_FILES['photo'];
    if (count($kept) + count($uploads) > 6) return [null, 'A product can have up to six photos. Remove existing photos before adding more.'];
    $cover = post_str('cover_image');
    if (in_array($cover, $remove, true)) $cover = '';
    if ($cover !== '' && !in_array($cover, $kept, true)) return [null, 'Choose a retained photo as the cover.'];
    if ($cover !== '') {
        $kept = array_values(array_diff($kept, [$cover]));
        array_unshift($kept, $cover);
    }
    $new = [];
    foreach ($uploads as $upload) {
        [$filename, $error] = save_product_image($upload);
        if ($error) { product_images_cleanup($new); return [null, $error]; }
        if ($filename) $new[] = $filename;
    }
    return [['filenames' => array_merge($kept, $new), 'new' => $new, 'previous' => $existing, 'revision' => $revision], null];
}

function product_save_images($product, $data, $actor) {
    $plan = $data['image_plan'];
    if (!db_begin()) { product_images_cleanup($plan['new']); return false; }
    $ok = true;
    if ($product) {
        $locked = db_query('SELECT * FROM products WHERE id = ? FOR UPDATE', 'i', [(int)$product['id']]);
        $current = $locked[0] ?? null;
        $images = $current ? product_images_for($current) : false;
        $ok = $images !== false && $current
            && (($actor['role'] === 'vendor' && (int)$current['vendor_id'] === (int)$actor['id']) || ($actor['role'] === 'admin' && $current['vendor_id'] === null))
            && hash_equals($plan['revision'], product_images_revision($images))
            && product_update($product['id'], $data);
        $productId = (int)$product['id'];
    } else {
        $ok = product_create($data);
        $productId = db_insert_id();
    }
    if ($ok) $ok = db_query('DELETE FROM product_images WHERE product_id = ?', 'i', [$productId]);
    foreach ($plan['filenames'] as $position => $filename) {
        if ($ok) $ok = db_query('INSERT INTO product_images (product_id, filename, position) VALUES (?, ?, ?)', 'isi', [$productId, $filename, $position]);
    }
    if (!$ok || !db_commit()) {
        db_rollback();
        product_images_cleanup($plan['new']);
        return false;
    }
    product_images_cleanup(array_diff($plan['previous'], $plan['filenames']));
    return true;
}
