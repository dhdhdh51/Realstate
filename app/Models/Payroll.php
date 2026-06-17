<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Payroll extends Model
{
    protected static string $table = 'payrolls';
    protected static array $fillable = [
        'employee_id', 'month', 'year', 'total_days', 'paid_days', 'present_days',
        'absent_days', 'leave_days', 'half_days', 'overtime_hours', 'earnings', 'deductions',
        'gross_earnings', 'total_deductions', 'net_salary', 'status', 'is_locked',
        'processed_by', 'approved_by', 'remarks',
    ];

    public static function forPeriod(int $month, int $year): array
    {
        return self::db()->select(
            "SELECT p.*, e.full_name, e.employee_code, d.name AS department_name
             FROM payrolls p
             INNER JOIN employees e ON e.id = p.employee_id
             LEFT JOIN departments d ON d.id = e.department_id
             WHERE p.month = ? AND p.year = ?
             ORDER BY e.full_name",
            [$month, $year]
        );
    }

    public static function existing(int $employeeId, int $month, int $year): ?array
    {
        return self::query()
            ->where('employee_id', $employeeId)
            ->where('month', $month)
            ->where('year', $year)
            ->first();
    }

    public static function detail(int $id): ?array
    {
        return self::db()->selectOne(
            "SELECT p.*, e.full_name, e.employee_code, e.designation, e.bank_account_number, e.bank_name, e.pan,
                    d.name AS department_name
             FROM payrolls p
             INNER JOIN employees e ON e.id = p.employee_id
             LEFT JOIN departments d ON d.id = e.department_id
             WHERE p.id = ?",
            [$id]
        );
    }

    public static function forEmployee(int $employeeId): array
    {
        return self::query()->where('employee_id', $employeeId)
            ->orderBy('year', 'DESC')->orderBy('month', 'DESC')->get();
    }
}
