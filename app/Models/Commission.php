<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Commission extends Model
{
    protected static string $table = 'commissions';
    protected static array $fillable = [
        'employee_id', 'booking_id', 'type', 'amount', 'status', 'notes', 'approved_by', 'added_to_payroll',
    ];

    public static function withDetails(array $filters = []): array
    {
        $sql = "SELECT c.*, e.full_name, b.booking_code FROM commissions c
                INNER JOIN employees e ON e.id = c.employee_id
                LEFT JOIN bookings b ON b.id = c.booking_id";
        $clauses = [];
        $params = [];
        if (!empty($filters['employee_id'])) {
            $clauses[] = 'c.employee_id = ?';
            $params[] = $filters['employee_id'];
        }
        if (!empty($filters['status'])) {
            $clauses[] = 'c.status = ?';
            $params[] = $filters['status'];
        }
        if ($clauses) {
            $sql .= ' WHERE ' . implode(' AND ', $clauses);
        }
        $sql .= ' ORDER BY c.id DESC';
        return self::db()->select($sql, $params);
    }

    public static function approvedUnpaidFor(int $employeeId): float
    {
        return self::query()
            ->where('employee_id', $employeeId)
            ->where('status', 'Approved')
            ->where('added_to_payroll', 0)
            ->sum('amount');
    }
}
