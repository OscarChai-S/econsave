<?php
// Model: everything that touches the users table.
// Most functions return the data, null if nothing was found, or false if the database failed.

function user_find_by_email($email) {
    $rows = db_query("SELECT * FROM users WHERE email = ? AND role = 'customer' LIMIT 1", 's', [$email]);
    if ($rows === false) return false;
    return $rows[0] ?? null;
}

function user_find($id) {
    $rows = db_query('SELECT * FROM users WHERE id = ? LIMIT 1', 'i', [(int)$id]);
    if ($rows === false) return false;
    return $rows[0] ?? null;
}

function user_find_by_username($username) {
    $rows = db_query('SELECT * FROM users WHERE username = ? LIMIT 1', 's', [strtolower(trim($username))]);
    return $rows === false ? false : ($rows[0] ?? null);
}

function user_find_for_login($identifier) {
    return strpos($identifier, '@') !== false
        ? user_find_by_email(strtolower(trim($identifier)))
        : user_find_by_username($identifier);
}

function user_create_customer($name, $username, $email, $phone, $passwordHash) {
    return db_query(
        "INSERT INTO users (full_name, username, email, phone, password_hash, role, status, email_verified_at) VALUES (?, ?, ?, ?, ?, 'customer', 'active', UTC_TIMESTAMP())",
        'sssss', [$name, $username, $email, $phone, $passwordHash]
    );
}

function user_list() {
    return db_query('SELECT * FROM users ORDER BY id DESC');
}

// Vendors with their number of products. $status = 'active' | 'pending' | 'suspended' | null (all)
function user_vendors($status = null) {
    $sql = "SELECT u.*, (SELECT COUNT(*) FROM products p WHERE p.vendor_id = u.id AND p.status <> 'archived') AS product_count
            FROM users u WHERE u.role = 'vendor'";
    if ($status === null) {
        return db_query($sql . ' ORDER BY u.id DESC');
    }
    return db_query($sql . ' AND u.status = ? ORDER BY u.id DESC', 's', [$status]);
}

// $reason is kept for suspended or rejected accounts and cleared when the account is active again.
function user_set_status($id, $status, $reason = null) {
    return db_query('UPDATE users SET status = ?, suspend_reason = ? WHERE id = ?', 'ssi', [$status, $reason, (int)$id]);
}

function user_update_profile($id, $name, $phone) {
    return db_query('UPDATE users SET full_name = ?, phone = ? WHERE id = ?', 'ssi', [$name, $phone, (int)$id]);
}

function user_replace_photo($id, $photo) {
    if (!db_begin()) return [false, null];
    $rows = db_query('SELECT profile_photo FROM users WHERE id = ? FOR UPDATE', 'i', [(int)$id]);
    if (!$rows || !db_query('UPDATE users SET profile_photo = ? WHERE id = ?', 'si', [$photo, (int)$id]) || !db_commit()) {
        db_rollback();
        return [false, null];
    }
    return [true, $rows[0]['profile_photo']];
}

function user_set_password($id, $hash) {
    return db_query('UPDATE users SET password_hash = ?, must_change_password = 0, temporary_password_expires_at = NULL WHERE id = ?', 'si', [$hash, (int)$id]);
}

function user_count_by_role($role) {
    $rows = db_query('SELECT COUNT(*) AS n FROM users WHERE role = ?', 's', [$role]);
    return $rows === false ? false : (int)$rows[0]['n'];
}

// Changes a customer, staff or admin account to another of those roles. Vendors are managed on the Vendors page.
function user_set_role($id, $role) {
    if (!in_array($role, ['staff', 'admin'], true)) return false;
    return db_query("UPDATE users SET role = ? WHERE id = ? AND role IN ('staff','admin')", 'si', [$role, (int)$id]);
}

// Search by name, email or store name, optionally only one role. Newest first.
function user_search($q = '', $role = '') {
    $where = ['1 = 1'];
    $types = '';
    $params = [];
    if ($q !== '') {
        $where[] = '(full_name LIKE ? OR username LIKE ? OR email LIKE ? OR contact_email LIKE ? OR store_name LIKE ?)';
        $like = '%' . $q . '%';
        $types .= 'sssss';
        array_push($params, $like, $like, $like, $like, $like);
    }
    if (in_array($role, ['customer', 'vendor', 'staff', 'admin'], true)) {
        $where[] = 'role = ?';
        $types .= 's';
        $params[] = $role;
    }
    return db_query('SELECT * FROM users WHERE ' . implode(' AND ', $where) . ' ORDER BY id DESC LIMIT 200', $types, $params);
}

// How many people have each role, e.g. ['customer' => 12, 'vendor' => 3, 'staff' => 2, 'admin' => 1].
function user_role_counts() {
    $rows = db_query('SELECT role, COUNT(*) AS n FROM users GROUP BY role');
    if ($rows === false) return false;
    $out = ['customer' => 0, 'vendor' => 0, 'staff' => 0, 'admin' => 0];
    foreach ($rows as $r) $out[$r['role']] = (int)$r['n'];
    return $out;
}
