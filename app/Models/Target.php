<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Target extends Model
{
    protected static string $table = 'targets';
    protected static array $fillable = [
        'employee_id', 'department_id', 'assigned_by', 'period_type', 'category',
        'target_value', 'achieved_value', 'start_date', 'end_date', 'status', 'notes',
    ];

    public static function withDetails(array $filters = []): array
    {
        $sql = "SELECT t.*, e.full_name AS employee_name, e.employee_code,
                       d.name AS department_name, u.name AS assigned_by_name
                FROM targets t
                INNER JOIN employees e ON e.id = t.employee_id
                LEFT JOIN departments d ON d.id = t.department_id
                LEFT JOIN users u ON u.id = t.assigned_by";
        $clauses = [];
        $params = [];
        if (!empty($filters['employee_id'])) {
            $clauses[] = 't.employee_id = ?';
            $params[] = $filters['employee_id'];
        }
        if (!empty($filters['department_id'])) {
            $clauses[] = 't.department_id = ?';
            $params[] = $filters['department_id'];
        }
        if (!empty($filters['status'])) {
            $clauses[] = 't.status = ?';
            $params[] = $filters['status'];
        }
        if ($clauses) {
            $sql .= ' WHERE ' . implode(' AND ', $clauses);
        }
        $sql .= ' ORDER BY t.end_date DESC';
        return self::db()->select($sql, $params);
    }

    public static function percentage(array $target): float
    {
        $t = (float) $target['target_value'];
        if ($t <= 0) {
            return 0.0;
        }
        return min(100, round(((float) $target['achieved_value'] / $t) * 100, 1));
    }
}
