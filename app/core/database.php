<?php
// PDO and mysqldump take the host and optional port separately.
function db_endpoint() {
    if (preg_match('/^(\[[^\]]+\]|[^:]+):(\d+)$/D', DB_HOST, $parts)) {
        return [trim($parts[1], '[]'), (int)$parts[2]];
    }
    return [DB_HOST, null];
}

function db_connect($database = DB_NAME, $allowScripts = false) {
    [$host, $port] = db_endpoint();
    $dsn = 'mysql:host=' . $host . ';charset=utf8mb4';
    if ($port !== null) $dsn .= ';port=' . $port;
    if ($database !== null) $dsn .= ';dbname=' . $database;
    return new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_MULTI_STATEMENTS => $allowScripts,
    ]);
}

// Returns the connection (opened once), or false if MySQL cannot be reached.
function db() {
    static $conn = null;
    if ($conn === null) {
        try {
            $conn = db_connect();
        } catch (PDOException $error) {
            return false;
        }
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

    if (strlen($types) !== count($params)) return false;
    try {
        $stmt = $conn->prepare($sql);
        foreach ($params as $index => $value) {
            // PDO has no decimal type. Keep decimal values as strings and bind SQL NULL explicitly.
            $type = $types[$index] === 'i' ? PDO::PARAM_INT : PDO::PARAM_STR;
            $stmt->bindValue($index + 1, $value, $value === null ? PDO::PARAM_NULL : $type);
        }
        $stmt->execute();
        $GLOBALS['db_affected'] = $stmt->rowCount();
        $GLOBALS['db_insert_id'] = (int)$conn->lastInsertId();
        return $stmt->columnCount() ? $stmt->fetchAll() : true;
    } catch (PDOException $error) {
        // Callers use the MySQL driver code (e.g. 1062), not the SQLSTATE.
        $GLOBALS['db_errno'] = (int)($error->errorInfo[1] ?? 0);
        return false;
    }
}

// A failed lookup and a successful lookup without a matching row are distinct.
function db_first($sql, $types = '', $params = []) {
    $rows = db_query($sql, $types, $params);
    return $rows === false ? false : ($rows[0] ?? null);
}

// For queries selecting one COUNT expression, irrespective of its alias.
function db_count($sql, $types = '', $params = []) {
    $row = db_first($sql, $types, $params);
    return $row ? (int)reset($row) : false;
}

function db_last_errno()  { return (int)($GLOBALS['db_errno'] ?? 0); }       // 1062 = duplicate entry
function db_affected()    { return (int)($GLOBALS['db_affected'] ?? 0); }    // rows changed by the last UPDATE
function db_insert_id()   { return (int)($GLOBALS['db_insert_id'] ?? 0); }   // id made by the last INSERT

// Transactions: either every step is saved, or none of them.
function db_begin() {
    $conn = db();
    try {
        return $conn && $conn->beginTransaction();
    } catch (PDOException $error) {
        return false;
    }
}
function db_commit() {
    $conn = db();
    try {
        return $conn && $conn->commit();
    } catch (PDOException $error) {
        return false;
    }
}
function db_rollback() {
    $conn = db();
    try {
        return $conn && $conn->inTransaction() && $conn->rollBack();
    } catch (PDOException $error) {
        return false;
    }
}

function db_error_message() {
    return 'Could not reach the database. Start MySQL in XAMPP. For first-time setup, import database/setup/econsave.sql.';
}
