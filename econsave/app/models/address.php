<?php
// Model: a person's saved delivery addresses. Exactly one of them is the delivery address (is_default = 1).
if (!defined('MAX_ADDRESSES')) define('MAX_ADDRESSES', 5);

function address_list($userId) {
    return db_query('SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC', 'i', [(int)$userId]);
}

function address_find($id, $userId) {
    $rows = db_query('SELECT * FROM addresses WHERE id = ? AND user_id = ? LIMIT 1', 'ii', [(int)$id, (int)$userId]);
    if ($rows === false) return false;
    return $rows[0] ?? null;
}

// The address used for delivery (null if the person has none saved yet).
function address_default($userId) {
    $rows = db_query('SELECT * FROM addresses WHERE user_id = ? AND is_default = 1 LIMIT 1', 'i', [(int)$userId]);
    if ($rows === false) return false;
    return $rows[0] ?? null;
}

function address_count($userId) {
    $rows = db_query('SELECT COUNT(*) AS n FROM addresses WHERE user_id = ?', 'i', [(int)$userId]);
    return $rows === false ? false : (int)$rows[0]['n'];
}

// Checks the form fields. Returns an array of error messages (empty when everything is fine).
function address_validate($a) {
    $errors = [];
    $phone = preg_replace('/[\s-]/', '', $a['phone']);
    if (!preg_match('/^.{1,30}$/su', $a['label']))                          $errors['label'] = 'Give it a short name, like Home or Office.';
    if (!preg_match('/^\p{L}[\p{L}\s.\'-]{1,59}$/u', $a['recipient']))      $errors['recipient'] = 'Enter the name of the person receiving the order.';
    if (!preg_match('/^(\+?60|0)1\d{8,9}$/', $phone))                       $errors['phone'] = 'Enter a valid Malaysian mobile number.';
    if (!preg_match('/^.{5,160}$/su', $a['line']))                          $errors['line'] = 'Enter the street address (5 to 160 characters).';
    if (!preg_match('/^[\p{L}\s.\'-]{2,40}$/u', $a['city']))                $errors['city'] = 'Enter the city.';
    if (!preg_match('/^\d{5}$/', $a['postcode']))                           $errors['postcode'] = 'Enter a 5-digit postcode.';
    return $errors;
}

// Adds an address. The first one a person saves becomes their delivery address automatically.
function address_create($userId, $a) {
    $count = address_count($userId);
    if ($count === false) return false;
    return db_query(
        'INSERT INTO addresses (user_id, label, recipient, phone, line, city, postcode, is_default) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        'issssssi',
        [(int)$userId, $a['label'], $a['recipient'], $a['phone'], $a['line'], $a['city'], $a['postcode'], $count === 0 ? 1 : 0]
    );
}

function address_update($id, $userId, $a) {
    return db_query(
        'UPDATE addresses SET label = ?, recipient = ?, phone = ?, line = ?, city = ?, postcode = ? WHERE id = ? AND user_id = ?',
        'ssssssii',
        [$a['label'], $a['recipient'], $a['phone'], $a['line'], $a['city'], $a['postcode'], (int)$id, (int)$userId]
    );
}

// Makes one address the delivery address and every other one not.
function address_set_default($id, $userId) {
    if (!db_begin()) return false;
    $ok = db_query('UPDATE addresses SET is_default = 0 WHERE user_id = ?', 'i', [(int)$userId])
       && db_query('UPDATE addresses SET is_default = 1 WHERE id = ? AND user_id = ?', 'ii', [(int)$id, (int)$userId])
       && db_affected() === 1;
    if (!$ok) { db_rollback(); return false; }
    return db_commit();
}

// Deletes an address. If it was the delivery address, the newest remaining one takes over.
function address_delete($id, $userId) {
    $a = address_find($id, $userId);
    if ($a === false) return false;
    if (!$a) return true;
    if (!db_query('DELETE FROM addresses WHERE id = ? AND user_id = ?', 'ii', [(int)$id, (int)$userId])) return false;
    if ((int)$a['is_default'] === 1) {
        db_query('UPDATE addresses SET is_default = 1 WHERE user_id = ? ORDER BY id DESC LIMIT 1', 'i', [(int)$userId]);
    }
    return true;
}
