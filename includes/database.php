<?php
/**
 * Database Connection and Helper Functions
 * Newenia Platform - Unificada MySQLi
 */

defined('ROOT_PATH') or die('Direct access not allowed');

/**
 * Get database connection (singleton)
 */
function get_db_connection() {
    static $connection = null;
    if ($connection === null) {
        try {
            $connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            if ($connection->connect_error) {
                throw new Exception("Error de conexión: " . $connection->connect_error);
            }
            $connection->set_charset("utf8mb4");
        } catch (Exception $e) {
            log_error($e->getMessage());
            if (defined('DEBUG_MODE') && DEBUG_MODE) {
                die($e->getMessage());
            } else {
                die("Error del sistema. Por favor, intente más tarde.");
            }
        }
    }
    return $connection;
}

/**
 * Execute query with parameters
 */
function db_query($query, $params = []) {
    $db = get_db_connection();
    $stmt = $db->prepare($query);

    if (!$stmt) {
        log_error("Query preparation failed: " . $db->error, 'DATABASE');
        return false;
    }

    if (!empty($params)) {
        $types = '';
        $values = [];

        foreach ($params as $param) {
            if (is_int($param)) {
                $types .= 'i';
            } elseif (is_float($param)) {
                $types .= 'd';
            } elseif (is_string($param)) {
                $types .= 's';
            } else {
                $types .= 'b';
            }
            $values[] = $param;
        }

        $stmt->bind_param($types, ...$values);
    }

    if (!$stmt->execute()) {
        log_error("Query execution failed: " . $stmt->error, 'DATABASE');
        return false;
    }

    return $stmt;
}

/**
 * Fetch single row
 */
function db_fetch($query, $params = []) {
    $stmt = db_query($query, $params);
    if (!$stmt) return null;

    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

/**
 * Fetch all rows
 */
function db_fetch_all($query, $params = []) {
    $stmt = db_query($query, $params);
    if (!$stmt) return [];

    $result = $stmt->get_result();
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    $stmt->close();
    return $rows;
}

/**
 * Insert record and return last insert ID
 */
function db_insert($table, $data) {
    if (empty($data)) return false;

    $columns = implode(', ', array_keys($data));
    $placeholders = implode(', ', array_fill(0, count($data), '?'));
    $values = array_values($data);

    $query = "INSERT INTO $table ($columns) VALUES ($placeholders)";
    $stmt = db_query($query, $values);

    if (!$stmt) return false;

    $insert_id = $stmt->insert_id;
    $stmt->close();
    return $insert_id;
}

/**
 * Update records
 */
function db_update($table, $data, $where, $where_params = []) {
    if (empty($data)) return false;

    $set_parts = [];
    $values = [];

    foreach ($data as $column => $value) {
        $set_parts[] = "$column = ?";
        $values[] = $value;
    }

    $set_clause = implode(', ', $set_parts);
    $values = array_merge($values, $where_params);

    $query = "UPDATE $table SET $set_clause WHERE $where";
    $stmt = db_query($query, $values);

    if (!$stmt) return false;

    $affected = $stmt->affected_rows;
    $stmt->close();
    return $affected;
}

/**
 * Delete records
 */
function db_delete($table, $where, $params = []) {
    $query = "DELETE FROM $table WHERE $where";
    $stmt = db_query($query, $params);

    if (!$stmt) return false;

    $affected = $stmt->affected_rows;
    $stmt->close();
    return $affected;
}

/**
 * Count records
 */
function db_count($table, $where = '1', $params = []) {
    $query = "SELECT COUNT(*) as count FROM $table WHERE $where";
    $result = db_fetch($query, $params);
    return $result ? (int)$result['count'] : 0;
}

/**
 * Check if record exists
 */
function db_exists($table, $where, $params = []) {
    return db_count($table, $where, $params) > 0;
}

/**
 * Transactions
 */
function db_begin() { return get_db_connection()->begin_transaction(); }
function db_commit() { return get_db_connection()->commit(); }
function db_rollback() { return get_db_connection()->rollback(); }

/**
 * Escape string
 */
function db_escape($input) {
    if (is_array($input)) return array_map('db_escape', $input);
    return get_db_connection()->real_escape_string($input);
}

// Close connection on shutdown
register_shutdown_function(function() {
    $conn = get_db_connection();
    if ($conn) $conn->close();
});
