<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Base Active-Record style model.
 */
abstract class Model
{
    protected static string $table = '';
    protected static string $primaryKey = 'id';
    /** Columns allowed for mass assignment. */
    protected static array $fillable = [];

    public static function db(): Database
    {
        return Database::instance();
    }

    public static function table(): string
    {
        return static::$table;
    }

    public static function query(): QueryBuilder
    {
        return new QueryBuilder(static::$table);
    }

    public static function find(int|string $id): ?array
    {
        return self::query()->where(static::$primaryKey, $id)->first();
    }

    public static function findBy(string $column, mixed $value): ?array
    {
        return self::query()->where($column, $value)->first();
    }

    public static function all(?string $orderBy = null, string $dir = 'ASC'): array
    {
        $q = self::query();
        if ($orderBy) {
            $q->orderBy($orderBy, $dir);
        }
        return $q->get();
    }

    public static function create(array $data): int
    {
        $data = static::filterFillable($data);
        if (empty($data)) {
            return 0;
        }
        $columns = array_keys($data);
        $placeholders = implode(',', array_fill(0, count($columns), '?'));
        $colList = '`' . implode('`,`', $columns) . '`';
        $sql = "INSERT INTO `" . static::$table . "` ($colList) VALUES ($placeholders)";
        return self::db()->insert($sql, array_values($data));
    }

    public static function update(int|string $id, array $data): int
    {
        $data = static::filterFillable($data);
        if (empty($data)) {
            return 0;
        }
        $set = implode(', ', array_map(fn ($c) => "`$c` = ?", array_keys($data)));
        $sql = "UPDATE `" . static::$table . "` SET $set WHERE `" . static::$primaryKey . "` = ?";
        $params = array_merge(array_values($data), [$id]);
        return self::db()->execute($sql, $params);
    }

    public static function delete(int|string $id): int
    {
        $sql = "DELETE FROM `" . static::$table . "` WHERE `" . static::$primaryKey . "` = ?";
        return self::db()->execute($sql, [$id]);
    }

    public static function count(): int
    {
        return self::query()->count();
    }

    protected static function filterFillable(array $data): array
    {
        if (empty(static::$fillable)) {
            return $data;
        }
        return array_intersect_key($data, array_flip(static::$fillable));
    }
}
