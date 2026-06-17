<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Leave extends Model
{
    protected static string $table = 'leaves';
    protected static array $fillable = [
        'employee_id', 'leave_type_id', 'from_date', 'to_date', 'days', 'reason',
        'status', 'manager_approved_by', 'hr_approved_by', 'approver_remarks', 'applied_at',
    ];

    public static function withDetails(array $where = []): array
    {
        $sql = "SELECT l.*, e.full_name, e.employee_code, e.department_id, t.name AS type_name, t.is_paid
                FROM leaves l
                INNER JOIN employees e ON e.id = l.employee_id
                INNER JOIN leave_types t ON t.id = l.leave_type_id";
        $params = [];
        $clauses = [];
        foreach ($where as $col => $val) {
            $clauses[] = "l.$col = ?";
            $params[] = $val;
        }
        if ($clauses) {
            $sql .= ' WHERE ' . implode(' AND ', $clauses);
        }
        $sql .= ' ORDER BY l.id DESC';
        return self::db()->select($sql, $params);
    }

    public static function forEmployee(int $employeeId): array
    {
        return self::withDetails(['employee_id' => $employeeId]);
    }

    public static function approvedForDate(int $employeeId, string $date): ?array
    {
        return self::query()
            ->where('employee_id', $employeeId)
            ->where('status', 'Approved')
            ->whereRaw('? BETWEEN from_date AND to_date', [$date])
            ->first();
    }
}
