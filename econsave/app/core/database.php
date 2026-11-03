<?php
// Database helpers using procedural mysqli functions.

// Returns the connection (opened once), or false if MySQL cannot be reached.
function db() {
    static $conn = null;
    if ($conn === null) {
        mysqli_report(MYSQLI_REPORT_OFF);   // return false on errors instead of throwing
        $link = @mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if (!$link) {
            return false;
        }
        mysqli_set_charset($link, 'utf8mb4');
        $conn = $link;
    }
    return $conn;
}

// Runs a prepared statement.
//   $types  = one letter per ? (s = text, i = whole number, d = decimal), e.g. 'ss'
//   $params = the values, in order
// Returns: array of rows for SELECT, true for INSERT/UPDATE/DELETE, false on any error.
function db_query($sql, $types = '', $params = []) {
    $GLOBALS['db_errno'] = 0;
    $GLOBALS['db_affected'] = 0;
    $GLOBALS['db_insert_id'] = 0;
    $conn = db();
    if (!$conn) return false;

    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        $GLOBALS['db_errno'] = mysqli_errno($conn);
        return false;
    }
    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    if (!mysqli_stmt_execute($stmt)) {
        $GLOBALS['db_errno'] = mysqli_stmt_errno($stmt);
        mysqli_stmt_close($stmt);
        return false;
    }
    $GLOBALS['db_affected'] = mysqli_stmt_affected_rows($stmt);
    $GLOBALS['db_insert_id'] = mysqli_stmt_insert_id($stmt);

    $result = mysqli_stmt_get_result($stmt);
    if ($result === false) {            // no result set: it was an INSERT/UPDATE/DELETE
        mysqli_stmt_close($stmt);
        return true;
    }
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    mysqli_stmt_close($stmt);
    return $rows;
}

function db_last_errno()  { return (int)($GLOBALS['db_errno'] ?? 0); }       // 1062 = duplicate entry
function db_affected()    { return (int)($GLOBALS['db_affected'] ?? 0); }    // rows changed by the last UPDATE
function db_insert_id()   { return (int)($GLOBALS['db_insert_id'] ?? 0); }   // id made by the last INSERT

// Transactions: either every step is saved, or none of them.
function db_begin() {
    $conn = db();
    return $conn ? mysqli_begin_transaction($conn) : false;
}
function db_commit() {
    $conn = db();
    return $conn ? mysqli_commit($conn) : false;
}
function db_rollback() {
    $conn = db();
    if ($conn) mysqli_rollback($conn);
}

function db_error_message() {
    return 'Could not reach the database. Start MySQL in XAMPP. For first-time setup, import database/setup/econsave.sql.';
}
