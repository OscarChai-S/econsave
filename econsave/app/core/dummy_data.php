<?php
// Temporary sample data so the pages have something to show.
// Later, replace these functions with real model functions that read the database.
define('DELIVERY_FEE', 5.00);

function dummy_categories() {
    return [
        'fresh-produce' => ['name' => 'Fresh produce',  'icon' => '🥬', 'blurb' => 'Vegetables and fruit, picked fresh.'],
        'meat-seafood'  => ['name' => 'Meat & seafood', 'icon' => '🐟', 'blurb' => 'Poultry, meat and the day\'s catch.'],
        'dairy-eggs'    => ['name' => 'Dairy & eggs',   'icon' => '🥛', 'blurb' => 'Milk, yoghurt and eggs for the fridge.'],
        'bakery'        => ['name' => 'Bakery',         'icon' => '🍞', 'blurb' => 'Breads and pastries baked daily.'],
        'drinks'        => ['name' => 'Drinks',         'icon' => '🧃', 'blurb' => 'Juices, water and everyday drinks.'],
        'household'     => ['name' => 'Household',      'icon' => '🧺', 'blurb' => 'Cleaning and eco-friendly home basics.'],
    ];
}

function dummy_products() {
    // id, category slug, name, price (RM), unit, icon
    $rows = [
        [1,  'fresh-produce', 'Local bananas',         3.50,  'per kg',     '🍌'],
        [2,  'fresh-produce', 'Cameron tomatoes',      5.90,  'per 500 g',  '🍅'],
        [3,  'fresh-produce', 'Green spinach',         2.80,  'per bunch',  '🥬'],
        [4,  'meat-seafood',  'Kampung chicken',       14.90, 'per kg',     '🍗'],
        [5,  'meat-seafood',  'Fresh prawns',          24.00, 'per 500 g',  '🦐'],
        [6,  'meat-seafood',  'Mackerel',              11.50, 'per kg',     '🐟'],
        [7,  'dairy-eggs',    'Fresh milk 1 L',        7.20,  'each',       '🥛'],
        [8,  'dairy-eggs',    'Grade A eggs',          4.80,  'per 10 pcs', '🥚'],
        [9,  'dairy-eggs',    'Plain yoghurt',         3.20,  'per cup',    '🍶'],
        [10, 'bakery',        'Wholemeal bread',       4.50,  'per loaf',   '🍞'],
        [11, 'bakery',        'Butter croissant',      2.90,  'each',       '🥐'],
        [12, 'bakery',        'Kaya buns',             5.50,  'per 4 pcs',  '🧁'],
        [13, 'drinks',        'Orange juice 1 L',      6.90,  'each',       '🧃'],
        [14, 'drinks',        'Mineral water 1.5 L',   1.60,  'each',       '💧'],
        [15, 'drinks',        'Soy milk',              4.30,  'each',       '🥤'],
        [16, 'household',     'Dish soap',             3.90,  'each',       '🧼'],
        [17, 'household',     'Reusable shopping bag', 2.00,  'each',       '🛍️'],
        [18, 'household',     'Eco laundry liquid',    14.50, 'per 2 L',    '🧴'],
    ];
    $out = [];
    foreach ($rows as $r) {
        $out[$r[0]] = ['id' => $r[0], 'category' => $r[1], 'name' => $r[2],
                       'price' => $r[3], 'unit' => $r[4], 'icon' => $r[5]];
    }
    return $out;
}

function dummy_by_category($slug) {
    $list = [];
    foreach (dummy_products() as $p) {
        if ($p['category'] === $slug) $list[] = $p;
    }
    return $list;
}

function dummy_find($id) {
    $all = dummy_products();
    return $all[(int)$id] ?? null;
}

function dummy_cart() {
    $lines = [[1, 2], [7, 1], [13, 3]];   // product id, quantity
    $items = [];
    $subtotal = 0;
    foreach ($lines as $line) {
        $p = dummy_find($line[0]);
        $p['qty']  = $line[1];
        $p['line'] = $p['price'] * $line[1];
        $subtotal += $p['line'];
        $items[] = $p;
    }
    return ['items' => $items, 'subtotal' => $subtotal,
            'delivery' => DELIVERY_FEE, 'total' => $subtotal + DELIVERY_FEE];
}

function dummy_orders() {
    return [
        ['no' => 'ES-1004', 'date' => '22 Oct 2026', 'customer' => 'Aisyah Rahman', 'items' => 6, 'total' => 52.40, 'status' => 'pending'],
        ['no' => 'ES-1003', 'date' => '20 Oct 2026', 'customer' => 'Daniel Lim',    'items' => 4, 'total' => 31.80, 'status' => 'shipped'],
        ['no' => 'ES-1002', 'date' => '15 Oct 2026', 'customer' => 'Priya Nair',    'items' => 9, 'total' => 87.10, 'status' => 'delivered'],
        ['no' => 'ES-1001', 'date' => '02 Oct 2026', 'customer' => 'Aisyah Rahman', 'items' => 3, 'total' => 19.60, 'status' => 'delivered'],
    ];
}

// ---------------------------------------------------------------
// Sample data for the role pages (vendor / staff / admin)
// ---------------------------------------------------------------
function dummy_week_sales() {
    return ['Mon' => 420, 'Tue' => 610, 'Wed' => 380, 'Thu' => 720, 'Fri' => 905, 'Sat' => 1240, 'Sun' => 860];
}

// Stock level for every product. Low = below the minimum.
function dummy_inventory() {
    $stock = [1 => 48, 2 => 6, 3 => 22, 4 => 14, 5 => 4, 6 => 31, 7 => 60, 8 => 9, 9 => 27,
              10 => 12, 11 => 35, 12 => 3, 13 => 40, 14 => 120, 15 => 18, 16 => 26, 17 => 75, 18 => 8];
    $list = [];
    foreach (dummy_products() as $p) {
        $p['stock'] = $stock[$p['id']];
        $p['min']   = 10;
        $list[] = $p;
    }
    return $list;
}

// One vendor's own listings: product id, stock, status
function dummy_vendor_products() {
    $rows = [[1, 48, 'live'], [2, 6, 'live'], [3, 22, 'live'], [8, 0, 'out'], [9, 27, 'draft'], [12, 3, 'live']];
    $list = [];
    foreach ($rows as $r) {
        $p = dummy_find($r[0]);
        $p['stock'] = $r[1];
        $p['status'] = $r[2];
        $list[] = $p;
    }
    return $list;
}

function dummy_fulfilment() {
    return [
        'To pack' => [
            ['no' => 'ES-1004', 'customer' => 'Aisyah Rahman', 'items' => 6, 'slot' => 'Today 4pm to 6pm'],
            ['no' => 'ES-1005', 'customer' => 'Hafiz Aziz',    'items' => 3, 'slot' => 'Today 6pm to 8pm'],
        ],
        'Packing' => [
            ['no' => 'ES-1003', 'customer' => 'Daniel Lim',    'items' => 4, 'slot' => 'Tomorrow 9am to 11am'],
        ],
        'Out for delivery' => [
            ['no' => 'ES-1002', 'customer' => 'Priya Nair',    'items' => 9, 'slot' => 'Today 2pm to 4pm'],
            ['no' => 'ES-1001', 'customer' => 'Mei Ling Tan',  'items' => 2, 'slot' => 'Today 3pm to 5pm'],
        ],
    ];
}

function dummy_tickets() {
    return [
        ['id' => 'T-212', 'subject' => 'Missing item in order ES-1002', 'from' => 'Priya Nair',   'status' => 'pending'],
        ['id' => 'T-211', 'subject' => 'Change delivery time',          'from' => 'Hafiz Aziz',   'status' => 'pending'],
        ['id' => 'T-208', 'subject' => 'Refund for damaged milk',       'from' => 'Mei Ling Tan', 'status' => 'delivered'],
    ];
}

function dummy_users() {
    return [
        ['name' => 'Aisyah Rahman',      'email' => 'aisyah@econsave.test',  'role' => 'customer', 'joined' => '02 Sep 2026', 'status' => 'approved'],
        ['name' => 'Hafiz Aziz',         'email' => 'hafiz@econsave.test',   'role' => 'customer', 'joined' => '14 Sep 2026', 'status' => 'approved'],
        ['name' => 'Green Valley Farms', 'email' => 'vendor@econsave.test',  'role' => 'vendor',   'joined' => '20 Sep 2026', 'status' => 'approved'],
        ['name' => 'Daniel Lim',         'email' => 'staff@econsave.test',   'role' => 'staff',    'joined' => '01 Aug 2026', 'status' => 'approved'],
        ['name' => 'Priya Nair',         'email' => 'admin@econsave.test',   'role' => 'admin',    'joined' => '01 Aug 2026', 'status' => 'approved'],
        ['name' => 'Fresh Catch Sdn Bhd','email' => 'catch@econsave.test',   'role' => 'vendor',   'joined' => '18 Oct 2026', 'status' => 'pending'],
    ];
}

function dummy_vendors() {
    return [
        ['store' => 'Green Valley Farms',  'owner' => 'Lee Wei Han',    'ssm' => '202401012345', 'products' => 12, 'applied' => '20 Sep 2026', 'status' => 'approved'],
        ['store' => 'Kampung Bakery',      'owner' => 'Siti Aminah',    'ssm' => '202301045678', 'products' => 8,  'applied' => '02 Oct 2026', 'status' => 'approved'],
        ['store' => 'Fresh Catch Sdn Bhd', 'owner' => 'Ahmad Rizal',    'ssm' => '202501098765', 'products' => 0,  'applied' => '18 Oct 2026', 'status' => 'pending'],
        ['store' => 'EcoHome Supplies',    'owner' => 'Tan Mei Yee',    'ssm' => '202201034567', 'products' => 5,  'applied' => '21 Oct 2026', 'status' => 'pending'],
    ];
}
