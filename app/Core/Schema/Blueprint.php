<?php

declare(strict_types=1);

namespace App\Core\Schema;

/**
 * Fluent table definition that compiles to driver-specific DDL.
 * Keeps a single source of truth for both MySQL and SQLite.
 */
class Blueprint
{
    public string $table;
    /** @var array<int,array<string,mixed>> */
    public array $columns = [];
    /** @var array<int,string> */
    public array $indexes = [];
    /** @var array<int,string> */
    public array $foreignKeys = [];

    public function __construct(string $table)
    {
        $this->table = $table;
    }

    public function id(string $name = 'id'): self
    {
        $this->columns[] = ['name' => $name, 'type' => 'id'];
        return $this;
    }

    public function string(string $name, int $length = 255, bool $nullable = false, ?string $default = null): self
    {
        $this->columns[] = compact('name') + ['type' => 'string', 'length' => $length, 'nullable' => $nullable, 'default' => $default];
        return $this;
    }

    public function text(string $name, bool $nullable = true): self
    {
        $this->columns[] = ['name' => $name, 'type' => 'text', 'nullable' => $nullable, 'default' => null];
        return $this;
    }

    public function integer(string $name, bool $nullable = false, ?int $default = null): self
    {
        $this->columns[] = ['name' => $name, 'type' => 'integer', 'nullable' => $nullable, 'default' => $default];
        return $this;
    }

    public function bigInteger(string $name, bool $nullable = false, ?int $default = null): self
    {
        $this->columns[] = ['name' => $name, 'type' => 'bigint', 'nullable' => $nullable, 'default' => $default];
        return $this;
    }

    public function decimal(string $name, int $precision = 12, int $scale = 2, bool $nullable = false, ?string $default = '0.00'): self
    {
        $this->columns[] = ['name' => $name, 'type' => 'decimal', 'precision' => $precision, 'scale' => $scale, 'nullable' => $nullable, 'default' => $default];
        return $this;
    }

    public function boolean(string $name, bool $default = false): self
    {
        $this->columns[] = ['name' => $name, 'type' => 'boolean', 'nullable' => false, 'default' => $default ? '1' : '0'];
        return $this;
    }

    public function date(string $name, bool $nullable = true): self
    {
        $this->columns[] = ['name' => $name, 'type' => 'date', 'nullable' => $nullable, 'default' => null];
        return $this;
    }

    public function datetime(string $name, bool $nullable = true): self
    {
        $this->columns[] = ['name' => $name, 'type' => 'datetime', 'nullable' => $nullable, 'default' => null];
        return $this;
    }

    public function time(string $name, bool $nullable = true): self
    {
        $this->columns[] = ['name' => $name, 'type' => 'time', 'nullable' => $nullable, 'default' => null];
        return $this;
    }

    /**
     * ENUM stored as a short string. Validation happens at app level for portability.
     */
    public function enum(string $name, array $values, bool $nullable = false, ?string $default = null): self
    {
        $this->columns[] = ['name' => $name, 'type' => 'enum', 'values' => $values, 'nullable' => $nullable, 'default' => $default];
        return $this;
    }

    public function foreignId(string $name, bool $nullable = true): self
    {
        $this->columns[] = ['name' => $name, 'type' => 'fk', 'nullable' => $nullable, 'default' => null];
        return $this;
    }

    public function timestamps(): self
    {
        $this->columns[] = ['name' => 'created_at', 'type' => 'timestamp_create'];
        $this->columns[] = ['name' => 'updated_at', 'type' => 'timestamp_update'];
        return $this;
    }

    public function index(string ...$cols): self
    {
        $this->indexes[] = implode(',', $cols);
        return $this;
    }

    public function unique(string ...$cols): self
    {
        $this->indexes[] = 'UNIQUE:' . implode(',', $cols);
        return $this;
    }

    public function foreign(string $column, string $refTable, string $refColumn = 'id', string $onDelete = 'SET NULL'): self
    {
        $this->foreignKeys[] = "$column|$refTable|$refColumn|$onDelete";
        return $this;
    }
}
