<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class LeaveBalance extends Model
{
    protected static string $table = 'leave_balances';
    protected static array $fillable = ['employee_id', 'leave_type_id', 'year', 'allocated', 'used'];

    public static function forEmployee(int $employeeId, ?int $year = null): array
    {
        $year ??= (int) date('Y');
        return self::db()->select(
            "SELECT b.*, t.name AS type_name, t.is_paid, t.code
             FROM leave_balances b
             INNER JOIN leave_types t ON t.id = b.leave_type_id
             WHERE b.employee_id = ? AND b.year = ?
             ORDER BY t.name",
            [$employeeId, $year]
        );
    }

    public static function ensure(int $employeeId, int $leaveTypeId, int $year, float $allocated): array
    {
        $existing = self::query()
            ->where('employee_id', $employeeId)
            ->where('leave_type_id', $leaveTypeId)
            ->where('year', $year)
            ->first();
        if ($existing) {
            return $existing;
        }
        $id = self::create([
            'employee_id' => $employeeId,
            'leave_type_id' => $leaveTypeId,
            'year' => $year,
            'allocated' => $allocated,
            'used' => 0,
        ]);
        return self::find($id);
    }

    public static function addUsed(int $employeeId, int $leaveTypeId, int $year, float $days): void
    {
        self::db()->execute(
            'UPDATE leave_balances SET used = used + ? WHERE employee_id = ? AND leave_type_id = ? AND year = ?',
            [$days, $employeeId, $leaveTypeId, $year]
        );
    }
}
