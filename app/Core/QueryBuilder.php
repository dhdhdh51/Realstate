<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Small fluent query builder over the Database wrapper.
 */
class QueryBuilder
{
    protected Database $db;
    protected string $table;
    protected array $wheres = [];
    protected array $bindings = [];
    protected array $orders = [];
    protected ?int $limit = null;
    protected ?int $offset = null;
    protected string $columns = '*';
    protected array $joins = [];

    public function __construct(string $table)
    {
        $this->db = Database::instance();
        $this->table = $table;
    }

    public function select(string $columns): self
    {
        $this->columns = $columns;
        return $this;
    }

    public function join(string $clause): self
    {
        $this->joins[] = $clause;
        return $this;
    }

    public function where(string $column, mixed $operator = null, mixed $value = null): self
    {
        if (func_num_args() === 2) {
            $value = $operator;
            $operator = '=';
        }
        $this->wheres[] = "`" . str_replace('.', '`.`', $column) . "` $operator ?";
        $this->bindings[] = $value;
        return $this;
    }

    public function whereRaw(string $sql, array $bindings = []): self
    {
        $this->wheres[] = $sql;
        foreach ($bindings as $b) {
            $this->bindings[] = $b;
        }
        return $this;
    }

    public function whereIn(string $column, array $values): self
    {
        if (empty($values)) {
            $this->wheres[] = '1 = 0';
            return $this;
        }
        $placeholders = implode(',', array_fill(0, count($values), '?'));
        $this->wheres[] = "`$column` IN ($placeholders)";
        foreach ($values as $v) {
            $this->bindings[] = $v;
        }
        return $this;
    }

    public function orderBy(string $column, string $dir = 'ASC'): self
    {
        $dir = strtoupper($dir) === 'DESC' ? 'DESC' : 'ASC';
        $this->orders[] = "$column $dir";
        return $this;
    }

    public function limit(int $limit): self
    {
        $this->limit = $limit;
        return $this;
    }

    public function offset(int $offset): self
    {
        $this->offset = $offset;
        return $this;
    }

    protected function compile(): string
    {
        $sql = "SELECT {$this->columns} FROM `{$this->table}`";
        foreach ($this->joins as $j) {
            $sql .= " $j";
        }
        if ($this->wheres) {
            $sql .= ' WHERE ' . implode(' AND ', $this->wheres);
        }
        if ($this->orders) {
            $sql .= ' ORDER BY ' . implode(', ', $this->orders);
        }
        if ($this->limit !== null) {
            $sql .= ' LIMIT ' . $this->limit;
        }
        if ($this->offset !== null) {
            $sql .= ' OFFSET ' . $this->offset;
        }
        return $sql;
    }

    public function get(): array
    {
        return $this->db->select($this->compile(), $this->bindings);
    }

    public function first(): ?array
    {
        $this->limit(1);
        $rows = $this->get();
        return $rows[0] ?? null;
    }

    public function count(): int
    {
        $sql = "SELECT COUNT(*) AS c FROM `{$this->table}`";
        foreach ($this->joins as $j) {
            $sql .= " $j";
        }
        if ($this->wheres) {
            $sql .= ' WHERE ' . implode(' AND ', $this->wheres);
        }
        $row = $this->db->selectOne($sql, $this->bindings);
        return (int) ($row['c'] ?? 0);
    }

    public function sum(string $column): float
    {
        $sql = "SELECT COALESCE(SUM(`$column`),0) AS s FROM `{$this->table}`";
        if ($this->wheres) {
            $sql .= ' WHERE ' . implode(' AND ', $this->wheres);
        }
        $row = $this->db->selectOne($sql, $this->bindings);
        return (float) ($row['s'] ?? 0);
    }
}
