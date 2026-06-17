<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class AttendanceCorrection extends Model
{
    protected static string $table = 'attendance_corrections';
    protected static array $fillable = [
        'attendance_id', 'employee_id', 'work_date', 'requested_by', 'requested_status',
        'requested_check_in', 'requested_check_out', 'reason', 'status', 'approved_by', 'approver_remarks',
    ];

    public static function pending(): array
    {
        return self::db()->select(
            "SELECT c.*, e.full_name, e.employee_code FROM attendance_corrections c
             INNER JOIN employees e ON e.id = c.employee_id
             WHERE c.status = 'Pending' ORDER BY c.id DESC"
        );
    }

    public static function forEmployee(int $employeeId): array
    {
        return self::query()->where('employee_id', $employeeId)->orderBy('id', 'DESC')->get();
    }
}
