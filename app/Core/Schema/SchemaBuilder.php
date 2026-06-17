<?php

declare(strict_types=1);

namespace App\Core\Schema;

use App\Core\Database;

/**
 * Compiles Blueprint definitions into CREATE TABLE statements for the active driver.
 */
class SchemaBuilder
{
    protected string $driver;

    public function __construct()
    {
        $this->driver = Database::instance()->driver();
    }

    public function create(Blueprint $t): string
    {
        $isSqlite = $this->driver === 'sqlite';
        $cols = [];
        $constraints = [];

        foreach ($t->columns as $c) {
            $cols[] = '    ' . $this->columnSql($c, $isSqlite);
        }

        // Foreign keys
        foreach ($t->foreignKeys as $fk) {
            [$column, $refTable, $refColumn, $onDelete] = explode('|', $fk);
            $constraints[] = "    FOREIGN KEY (`$column`) REFERENCES `$refTable`(`$refColumn`) ON DELETE $onDelete ON UPDATE CASCADE";
        }

        $body = implode(",\n", array_merge($cols, $constraints));

        if ($isSqlite) {
            $sql = "CREATE TABLE IF NOT EXISTS `{$t->table}` (\n$body\n);";
        } else {
            $sql = "CREATE TABLE IF NOT EXISTS `{$t->table}` (\n$body\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
        }

        return $sql;
    }

    /** @return array<int,string> index statements */
    public function indexes(Blueprint $t): array
    {
        $out = [];
        $i = 0;
        foreach ($t->indexes as $idx) {
            $unique = false;
            if (str_starts_with($idx, 'UNIQUE:')) {
                $unique = true;
                $idx = substr($idx, 7);
            }
            $cols = array_map('trim', explode(',', $idx));
            $name = $t->table . '_' . implode('_', $cols) . '_idx' . $i++;
            $colList = implode('`,`', $cols);
            $u = $unique ? 'UNIQUE ' : '';
            $out[] = "CREATE {$u}INDEX IF NOT EXISTS `$name` ON `{$t->table}` (`$colList`);";
        }
        return $out;
    }

    protected function columnSql(array $c, bool $isSqlite): string
    {
        $name = $c['name'];
        $type = $c['type'];

        switch ($type) {
            case 'id':
                return $isSqlite
                    ? "`$name` INTEGER PRIMARY KEY AUTOINCREMENT"
                    : "`$name` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY";

            case 'string':
                $sql = "`$name` VARCHAR({$c['length']})";
                break;
            case 'text':
                $sql = "`$name` TEXT";
                break;
            case 'integer':
                $sql = "`$name` INTEGER";
                break;
            case 'bigint':
            case 'fk':
                $sql = $isSqlite ? "`$name` INTEGER" : "`$name` BIGINT UNSIGNED";
                break;
            case 'decimal':
                $sql = "`$name` DECIMAL({$c['precision']},{$c['scale']})";
                break;
            case 'boolean':
                $sql = $isSqlite ? "`$name` INTEGER" : "`$name` TINYINT(1)";
                break;
            case 'date':
                $sql = "`$name` DATE";
                break;
            case 'datetime':
                $sql = "`$name` DATETIME";
                break;
            case 'time':
                $sql = "`$name` TIME";
                break;
            case 'enum':
                $len = max(array_map('strlen', $c['values'])) + 5;
                $sql = "`$name` VARCHAR($len)";
                break;
            case 'timestamp_create':
                return $isSqlite
                    ? "`$name` DATETIME DEFAULT CURRENT_TIMESTAMP"
                    : "`$name` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP";
            case 'timestamp_update':
                return $isSqlite
                    ? "`$name` DATETIME DEFAULT CURRENT_TIMESTAMP"
                    : "`$name` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP";
            default:
                $sql = "`$name` VARCHAR(255)";
        }

        // Nullability
        $nullable = $c['nullable'] ?? true;
        $sql .= $nullable ? ' NULL' : ' NOT NULL';

        // Default
        $default = $c['default'] ?? null;
        if ($default !== null) {
            if (in_array($type, ['integer', 'bigint', 'decimal', 'boolean'], true)) {
                $sql .= " DEFAULT $default";
            } else {
                $sql .= " DEFAULT '" . str_replace("'", "''", (string) $default) . "'";
            }
        }

        return $sql;
    }
}
