<?php
// The Sell page: vendors and admins can list, edit and remove products.

function sell_units() {
    return ['each', 'per kg', 'per 500 g', 'per 10 pcs', 'per pack', 'per bunch', 'per loaf', 'per litre'];
}

// Checks who is using the page and returns that user's row from the database.
function sell_user() {
    require_role(['vendor', 'admin']);
    $me = user_find($_SESSION['user']['id']);
    if ($me === false) db_fail();
    if (!$me || $me['status'] === 'suspended') redirect('/auth/logout');
    return $me;
}

// Where to go after saving.
function sell_done_path($role) {
    $paths = ['vendor' => '/vendor/products', 'staff' => '/staff/inventory', 'admin' => '/admin/products'];
    return $paths[$role] ?? '/';
}

function sell_blank() {
    return ['name' => '', 'category_id' => 0, 'price' => '', 'unit' => 'each', 'stock' => '', 'description' => '', 'vendor_id' => '', 'brand' => '', 'ingredients' => '', 'storage' => '', 'origin' => ''];
}

function sell_from_product($p) {
    return ['name' => $p['name'], 'category_id' => (int)$p['category_id'], 'price' => $p['price'], 'unit' => $p['unit'],
            'stock' => (string)$p['stock'], 'description' => $p['description'],
            'vendor_id' => ($p['vendor_id'] === null) ? '' : (string)$p['vendor_id'],
            'brand' => $p['brand'] ?? '', 'ingredients' => $p['ingredients'] ?? '', 'storage' => $p['storage'] ?? '', 'origin' => $p['origin'] ?? ''];
}

// True when a vendor's change to a live product needs staff to look at it again (not just the stock).
function sell_needs_review($existing, $old, $newImage) {
    return $newImage !== null
        || $old['brand'] !== ($existing['brand'] ?? '')
        || $old['ingredients'] !== ($existing['ingredients'] ?? '')
        || $old['storage'] !== ($existing['storage'] ?? '')
        || $old['origin'] !== ($existing['origin'] ?? '')
        || $old['name'] !== $existing['name']
        || $old['description'] !== $existing['description']
        || $old['unit'] !== $existing['unit']
        || (int)$old['category_id'] !== (int)$existing['category_id']
        || round((float)$old['price'], 2) !== round((float)$existing['price'], 2);
}

// The message shown after saving.
function sell_saved_message($status, $editing) {
    if ($status === 'pending') return 'Sent for review. It goes on sale once Econsave staff approve it.';
    if ($status === 'draft')   return 'Saved as a draft.';
    return $editing ? 'Changes saved.' : 'Your product is now live.';
}

// Reads and checks the form. Returns [data to save, errors, values to show again].
function sell_collect($me, $existing) {
    $errors = [];
    $old = [
        'name' => post_str('name'), 'category_id' => (int)post_str('category_id'), 'price' => post_str('price'),
        'unit' => post_str('unit'), 'stock' => post_str('stock'), 'description' => post_str('description'),
        'vendor_id' => post_str('vendor_id'),
        'brand' => post_str('brand'), 'ingredients' => post_str('ingredients'), 'storage' => post_str('storage'), 'origin' => post_str('origin'),
    ];
    $category = category_find($old['category_id']);
    if ($category === false) db_fail();

    if (!preg_match('/^.{2,80}$/su', $old['name'])) $errors['name'] = 'Enter a product name (2 to 80 characters).';
    if (!$category) $errors['category_id'] = 'Choose a category.';
    if (!is_numeric($old['price']) || $old['price'] < 0.10 || $old['price'] > 9999.99
        || abs($old['price'] * 100 - round($old['price'] * 100)) > 0.0001) {
        $errors['price'] = 'Enter a price from RM 0.10 to RM 9,999.99 (up to 2 decimals).';
    }
    if (!in_array($old['unit'], sell_units(), true)) $errors['unit'] = 'Choose how it is sold.';
    if (!ctype_digit($old['stock']) || (int)$old['stock'] > 99999) $errors['stock'] = 'Enter the stock as a whole number (0 to 99,999).';
    if (strlen($old['description']) > 1000) $errors['description'] = 'Keep the description under 1,000 characters.';
    foreach (['brand' => 80, 'origin' => 100, 'ingredients' => 1000, 'storage' => 500] as $key => $limit) {
        if (strlen($old[$key]) > $limit) $errors[$key] = 'Keep this information under ' . $limit . ' characters.';
    }

    $vendorId = null;
    if ($me['role'] === 'vendor') {
        $vendorId = (int)$me['id'];
    } elseif ($old['vendor_id'] !== '') {
        $errors['vendor_id'] = 'Administrators cannot publish as a vendor. Create an Econsave house listing instead.';
    }

    $image = $existing['image'] ?? null;
    $newImage = null;
    $imagePlan = null;
    if (!$errors) {                                    // only save the photo when everything else is fine
        [$imagePlan, $imageError] = product_images_plan($existing);
        if ($imageError) $errors['photo'] = $imageError;
        else {
            $image = $imagePlan['filenames'][0] ?? null;
            $newImage = $imagePlan['filenames'] !== $imagePlan['previous'] ? true : null;
        }
    }

    // Who checks what: a vendor's listing goes to staff first. Staff and admins publish straight away.
    if (post_str('action') === 'draft') {
        $status = 'draft';
    } elseif ($me['role'] !== 'vendor') {
        $status = 'live';
    } elseif ($existing && $existing['status'] === 'live' && !sell_needs_review($existing, $old, $newImage)) {
        $status = 'live';          // only the stock (or nothing important) changed, so it stays on sale
    } else {
        $status = 'pending';       // a new listing, or a change to the name, price, photo or description
    }

    $data = [
        'vendor_id' => $vendorId, 'category_id' => (int)$old['category_id'], 'name' => $old['name'],
        'description' => $old['description'], 'price' => round((float)$old['price'], 2), 'unit' => $old['unit'],
        'stock' => (int)$old['stock'], 'icon' => $category ? $category['icon'] : '🛒', 'image' => $image,
        'status' => $status, 'review_note' => null,
        'brand' => $old['brand'], 'ingredients' => $old['ingredients'], 'storage' => $old['storage'], 'origin' => $old['origin'],
        'image_plan' => $imagePlan,
    ];
    return [$data, $errors, $old];
}

function sell_render($me, $product, $old, $errors, $blocked) {
    $categories = category_all();
    if ($categories === false) db_fail();
    $isVendor = ($me['role'] === 'vendor');
    $listings = product_list(['statuses' => ['live', 'pending', 'rejected', 'draft'], 'vendor_id' => $isVendor ? (int)$me['id'] : 0, 'limit' => 6]);
    if ($listings === false) db_fail();
    $images = product_images_for($product);
    if ($images === false) db_fail();

    render('sell/index', [
        'title' => $product ? 'Edit product' : 'Sell a product', 'me' => $me, 'product' => $product,
        'old' => $old, 'errors' => $errors, 'blocked' => $blocked, 'categories' => $categories,
        'listings' => $listings, 'units' => sell_units(),
        'images' => $images,
    ]);
}

// URL: /sell   (new product)
function sell_index() {
    $me = sell_user();
    $errors = [];
    $old = sell_blank();
    if ($me['role'] === 'vendor' && $me['status'] !== 'active') {
        sell_render($me, null, $old, $errors, true);
        return;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();
        list($data, $errors, $old) = sell_collect($me, null);
        if (!$errors) {
            if (!product_save_images(null, $data, $me)) db_fail();
            notice(sell_saved_message($data['status'], false));
            redirect(sell_done_path($me['role']));
        }
    }
    sell_render($me, null, $old, $errors, false);
}

// URL: /sell/edit/<product id>
function sell_edit($id = 0) {
    $me = sell_user();
    $product = product_find($id);
    if ($product === false) db_fail();
    if (!$product || ($me['role'] === 'vendor' && (int)$product['vendor_id'] !== (int)$me['id'])) {
        home_not_found();
        return;
    }
    if ($me['role'] === 'admin' && $product['vendor_id'] !== null) {
        home_forbidden(['vendor']);
        return;
    }
    $errors = [];
    $old = sell_from_product($product);
    if ($me['role'] === 'vendor' && $me['status'] !== 'active') {
        sell_render($me, $product, $old, $errors, true);
        return;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();
        list($data, $errors, $old) = sell_collect($me, $product);
        if (!$errors) {
            if (!product_save_images($product, $data, $me)) {
                $errors['photo'] = 'The product changed or could not be saved. Reload and try again.';
                sell_render($me, $product, $old, $errors, false);
                return;
            }
            notice(sell_saved_message($data['status'], true));
            redirect(sell_done_path($me['role']));
        }
    }
    sell_render($me, $product, $old, $errors, false);
}

// Form post: take a product off the shop.
function sell_archive() {
    $me = sell_user();
    post_only();
    $product = product_find((int)post_str('id'));
    if ($product === false) db_fail();
    if (!$product || ($me['role'] === 'vendor' && (int)$product['vendor_id'] !== (int)$me['id'])) {
        notice('Product not found.', 'error');
        back_to(sell_done_path($me['role']));
    }
    product_archive($product['id']);
    notice('"' . $product['name'] . '" was removed from the shop.');
    back_to(sell_done_path($me['role']));
}
