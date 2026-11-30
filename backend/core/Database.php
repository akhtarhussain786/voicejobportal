<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

class Database {
    private static ?PDO $instance = null;
    private static array $config = [];

    public static function setConfig(array $config): void {
        self::$config = $config;
        self::$instance = null; // reset if config changes
    }

    public static function getInstance(): PDO {
        if (self::$instance === null) {
            if (empty(self::$config)) {
                $appConfig = require dirname(__DIR__) . '/config/config.php';
                self::$config = $appConfig['db'] ?? [];
            }

            $driver = self::$config['driver'] ?? 'mysql';

            try {
                if ($driver === 'sqlite') {
                    $database = self::$config['database'] ?? ':memory:';
                    $dsn = "sqlite:{$database}";
                    self::$instance = new PDO($dsn, null, null, [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    ]);
                    self::$instance->exec('PRAGMA foreign_keys = ON;');
                } else {
                    $host = self::$config['host'] ?? '127.0.0.1';
                    $port = self::$config['port'] ?? 3306;
                    $db   = self::$config['database'] ?? 'voicejobportal';
                    $user = self::$config['username'] ?? 'root';
                    $pass = self::$config['password'] ?? '';
                    $charset = self::$config['charset'] ?? 'utf8mb4';

                    $dsn = "mysql:host={$host};port={$port};dbname={$db};charset={$charset}";

                    $options = [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES   => false, // Native prepared statements
                        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$charset} COLLATE " . (self::$config['collation'] ?? 'utf8mb4_unicode_ci'),
                    ];

                    self::$instance = new PDO($dsn, $user, $pass, $options);
                }
            } catch (PDOException $e) {
                error_log("Database connection failed: " . $e->getMessage());
                throw new RuntimeException("Database connection error: " . $e->getMessage(), 500, $e);
            }
        }

        return self::$instance;
    }

    /**
     * Set a custom PDO instance (useful for unit testing / mocking)
     */
    public static function setInstance(?PDO $pdo): void {
        self::$instance = $pdo;
    }

    /**
     * Run a prepared statement with parameters and return PDOStatement
     */
    public static function run(string $sql, array $params = []): \PDOStatement {
        $stmt = self::getInstance()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Fetch a single row
     */
    public static function fetchOne(string $sql, array $params = []): ?array {
        $stmt = self::run($sql, $params);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Fetch all matching rows
     */
    public static function fetchAll(string $sql, array $params = []): array {
        $stmt = self::run($sql, $params);
        return $stmt->fetchAll();
    }

    /**
     * Fetch single scalar value
     */
    public static function fetchColumn(string $sql, array $params = []): mixed {
        $stmt = self::run($sql, $params);
        return $stmt->fetchColumn();
    }

    /**
     * Helper to insert a record securely using prepared statements
     */
    public static function insert(string $table, array $data): int|string {
        $columns = array_keys($data);
        $placeholders = array_map(fn($col) => ":{$col}", $columns);

        $sql = sprintf(
            "INSERT INTO `%s` (`%s`) VALUES (%s)",
            $table,
            implode('`, `', $columns),
            implode(', ', $placeholders)
        );

        $params = [];
        foreach ($data as $col => $val) {
            $params[":{$col}"] = $val;
        }

        self::run($sql, $params);
        return self::getInstance()->lastInsertId();
    }

    /**
     * Helper to update a record securely using prepared statements
     */
    public static function update(string $table, array $data, string $where, array $whereParams = []): int {
        $setClauses = [];
        $params = [];

        foreach ($data as $col => $val) {
            $paramName = "set_{$col}";
            $setClauses[] = "`{$col}` = :{$paramName}";
            $params[":{$paramName}"] = $val;
        }

        $sql = sprintf("UPDATE `%s` SET %s WHERE %s", $table, implode(', ', $setClauses), $where);

        foreach ($whereParams as $k => $v) {
            $key = str_starts_with($k, ':') ? $k : ":{$k}";
            $params[$key] = $v;
        }

        $stmt = self::run($sql, $params);
        return $stmt->rowCount();
    }

    public static function beginTransaction(): bool {
        return self::getInstance()->beginTransaction();
    }

    public static function commit(): bool {
        return self::getInstance()->commit();
    }

    public static function rollBack(): bool {
        return self::getInstance()->rollBack();
    }
}
