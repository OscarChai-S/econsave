<?php
// Model: categories (the bubbles on the home page).

function category_all() {
    return db_query('SELECT * FROM categories ORDER BY id');
}

function category_find($id) {
    $rows = db_query('SELECT * FROM categories WHERE id = ? LIMIT 1', 'i', [(int)$id]);
    if ($rows === false) return false;
    return $rows[0] ?? null;
}

function category_find_by_slug($slug) {
    $rows = db_query('SELECT * FROM categories WHERE slug = ? LIMIT 1', 's', [$slug]);
    if ($rows === false) return false;
    return $rows[0] ?? null;
}

function category_create($name, $slug, $icon, $blurb, $top, $left) {
    return db_query(
        'INSERT INTO categories (name, slug, icon, blurb, bubble_top, bubble_left) VALUES (?, ?, ?, ?, ?, ?)',
        'ssssii',
        [$name, $slug, $icon, $blurb, (int)$top, (int)$left]
    );
}

function category_update($id, $name, $icon, $blurb, $top, $left) {
    return db_query(
        'UPDATE categories SET name = ?, icon = ?, blurb = ?, bubble_top = ?, bubble_left = ? WHERE id = ?',
        'sssiii',
        [$name, $icon, $blurb, (int)$top, (int)$left, (int)$id]
    );
}

// Every category with the number of live products in it: used by the shop filters.
function category_counts() {
    return db_query("SELECT c.id, c.slug, c.name, c.icon, COUNT(p.id) AS n
                     FROM categories c LEFT JOIN products p ON p.category_id = c.id AND p.status = 'live'
                     GROUP BY c.id, c.slug, c.name, c.icon ORDER BY c.id");
}
