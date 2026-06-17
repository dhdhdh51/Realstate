<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use PDOStatement;

/**
 * PDO database wrapper supporting MySQL (production) and SQLite (zero-config demo).
 */
class Database
{
    protected static ?Database $instance = null;
    protected PDO $pdo;
    protected string $driver;

    protected function __construct()
    {
        $this->driver = strtolower((string) Env::get('DB_DRIVER', 'mysql'));

        try {
            if ($this->driver === 'sqlite') {
                $path = Env::get('DB_SQLITE_PATH', 'storage/database.sqlite');
                if (!str_starts_with($path, '/')) {
                    $path = BASE_PATH . '/' . $path;
                }
                if (!is_dir(dirname($path))) {
                    @mkdir(dirname($path), 0775, true);
                }
                $this->pdo = new PDO('sqlite:' . $path);
                $this->pdo->exec('PRAGMA foreign_keys = ON');
            } else {
                $host = Env::get('DB_HOST', '127.0.0.1');
                $port = Env::get('DB_PORT', '3306');
                $db   = Env::get('DB_DATABASE', 'realestate_suite');
                $charset = Env::get('DB_CHARSET', 'utf8mb4');
                $dsn = "mysql:host=$host;port=$port;dbname=$db;charset=$charset";
                $this->pdo = new PDO(
                    $dsn,
                    (string) Env::get('DB_USERNAME', 'root'),
                    (string) Env::get('DB_PASSWORD', '')
                );
            }

            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $this->pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        } catch (PDOException $e) {
            throw new \RuntimeException('Database connection failed: ' . $e->getMessage());
        }
    }

    public static function instance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    public function driver(): string
    {
        return $this->driver;
    }

    public function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public function select(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)->fetchAll();
    }

    public function selectOne(string $sql, array $params = []): ?array
    {
        $row = $this->query($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public function insert(string $sql, array $params = []): int
    {
        $this->query($sql, $params);
        return (int) $this->pdo->lastInsertId();
    }

    public function execute(string $sql, array $params = []): int
    {
        return $this->query($sql, $params)->rowCount();
    }

    public function beginTransaction(): void
    {
        $this->pdo->beginTransaction();
    }

    public function commit(): void
    {
        $this->pdo->commit();
    }

    public function rollBack(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }

    public function tableExists(string $table): bool
    {
        try {
            if ($this->driver === 'sqlite') {
                $row = $this->selectOne(
                    "SELECT name FROM sqlite_master WHERE type='table' AND name = ?",
                    [$table]
                );
            } else {
                $row = $this->selectOne("SHOW TABLES LIKE ?", [$table]);
            }
            return $row !== null;
        } catch (\Throwable) {
            return false;
        }
    }
}
