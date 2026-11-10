<?php
function home_index() {
    $rows = category_all();
    if ($rows === false) db_fail();

    // One bubble per category. Positions are percentages over the home image (change them in Admin > Categories).
    $categories = [];
    foreach ($rows as $c) {
        $categories[] = ['name' => $c['name'], 'slug' => $c['slug'], 'icon' => $c['icon'],
                         'top' => (int)$c['bubble_top'], 'left' => (int)$c['bubble_left']];
    }
    $arrivals = product_list(['sort' => 'new', 'limit' => 8, 'in_stock' => true]);
    if ($arrivals === false) db_fail();
    render('home/index', ['title' => 'Econsave Marketplace', 'categories' => $categories, 'arrivals' => $arrivals]);
}

function home_not_found() {
    http_response_code(404);
    render('home/notfound', ['title' => 'Page not found']);
}

// Shown when a logged-in user opens a page their role cannot use.
function home_forbidden($roles = []) {
    http_response_code(403);
    $needed = implode(' or ', array_map('role_label', $roles));
    render('home/forbidden', ['title' => 'No access', 'needed' => $needed]);
}

// Shown when MySQL is not running or the tables are missing.
function db_fail() {
    http_response_code(500);
    render('home/dberror', ['title' => 'Database problem', 'message' => db_error_message()]);
    exit;
}
