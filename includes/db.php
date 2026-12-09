<?php
declare(strict_types=1);

/** One shared PDO connection. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = config('db');
        $pdo = new PDO(
            "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4",
            $c['user'],
            $c['pass'],
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // Real prepared statements: MySQL receives the SQL and the values separately.
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
        // Strict mode: MySQL refuses a value that is too long or missing, instead of
        // silently cutting it off. XAMPP leaves this off by default.
        $pdo->exec("SET SESSION sql_mode = CONCAT(@@sql_mode, ',STRICT_ALL_TABLES')");
        // Use the same clock in MySQL and PHP (lockout times, audit log).
        $pdo->prepare('SET time_zone = ?')->execute([date('P')]);
    }
    return $pdo;
}

/**
 * SECURITY (SQL injection): run a prepared statement. Values are passed in $params
 * and never joined into the SQL text, so they can never be read as SQL commands.
 */
function query(string $sql, array $params = []): PDOStatement
{
    $statement = db()->prepare($sql);
    // Each value is sent with its type: whole numbers as integers (needed for LIMIT ?),
    // null as NULL, everything else as text.
    foreach (array_values($params) as $i => $value) {
        $statement->bindValue($i + 1, $value, match (true) {
            is_int($value)  => PDO::PARAM_INT,
            $value === null => PDO::PARAM_NULL,
            default         => PDO::PARAM_STR,
        });
    }
    $statement->execute();
    return $statement;
}

/** True when an INSERT/UPDATE failed because a unique value already exists. */
function is_duplicate_error(PDOException $ex): bool
{
    return ($ex->errorInfo[1] ?? null) === 1062;
}
