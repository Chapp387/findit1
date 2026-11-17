<?php
/**
 * FindIt - Database connection (PDO singleton).
 *
 * db() always returns the same PDO object, so only one connection is opened
 * per request. All queries in the project use prepared statements through it.
 */

function db(): PDO
{
    static $pdo = null;   // kept between calls = singleton

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // throw on SQL errors
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // rows as associative arrays
                PDO::ATTR_EMULATE_PREPARES   => false,                  // real prepared statements
            ]);
        } catch (PDOException $ex) {
            // Never show connection details (password, host) to visitors.
            error_log('DB connection failed: ' . $ex->getMessage());
            http_response_code(500);
            exit('<h1>Database unavailable</h1><p>Could not connect to the database. '
               . 'Check the DB settings in src/config.php or the DB_* environment variables.</p>');
        }
    }
    return $pdo;
}

/**
 * Small shortcut: prepare + execute a query and return the statement.
 * Example: query('SELECT * FROM users WHERE id = ?', [$id])->fetch();
 */
function query(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}
