<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Attendance extends Model
{
    protected static string $table = 'attendances';
    protected static array $fillable = [
        'employee_id', 'work_date', 'check_in', 'check_out', 'status', 'working_hours',
        'late_minutes', 'early_minutes', 'overtime_hours', 'method',
        'check_in_lat', 'check_in_lng', 'check_out_lat', 'check_out_lng',
        'is_field', 'face_verified', 'photo', 'reason', 'ip', 'device', 'approved_by',
    ];

    public static function forDate(int $employeeId, string $date): ?array
    {
        return self::query()->where('employee_id', $employeeId)->where('work_date', $date)->first();
    }

    public static function forMonth(int $employeeId, int $month, int $year): array
    {
        $start = sprintf('%04d-%02d-01', $year, $month);
        $end = date('Y-m-t', strtotime($start));
        return self::query()
            ->where('employee_id', $employeeId)
            ->whereRaw('work_date BETWEEN ? AND ?', [$start, $end])
            ->orderBy('work_date')
            ->get();
    }

    public static function todayBoard(): array
    {
        $today = today();
        return self::db()->select(
            "SELECT a.*, e.full_name, e.employee_code, d.name AS department_name
             FROM attendances a
             INNER JOIN employees e ON e.id = a.employee_id
             LEFT JOIN departments d ON d.id = e.department_id
             WHERE a.work_date = ?
             ORDER BY a.check_in DESC",
            [$today]
        );
    }

    /** Summary counts for a month for one employee. */
    public static function monthSummary(int $employeeId, int $month, int $year): array
    {
        $rows = self::forMonth($employeeId, $month, $year);
        $summary = [
            'present' => 0, 'late' => 0, 'half_day' => 0, 'absent' => 0,
            'leave' => 0, 'weekly_off' => 0, 'holiday' => 0,
            'overtime_hours' => 0.0, 'working_hours' => 0.0, 'paid_days' => 0.0,
        ];
        foreach ($rows as $r) {
            switch ($r['status']) {
                case 'Present':
                case 'Overtime':
                case 'Field Attendance':
                    $summary['present']++;
                    $summary['paid_days'] += 1;
                    break;
                case 'Late':
                    $summary['late']++;
                    $summary['paid_days'] += 1;
                    break;
                case 'Half Day':
                case 'Early Checkout':
                    $summary['half_day']++;
                    $summary['paid_days'] += 0.5;
                    break;
                case 'Leave':
                    $summary['leave']++;
                    $summary['paid_days'] += 1;
                    break;
                case 'Weekly Off':
                    $summary['weekly_off']++;
                    $summary['paid_days'] += 1;
                    break;
                case 'Holiday':
                    $summary['holiday']++;
                    $summary['paid_days'] += 1;
                    break;
                case 'Absent':
                    $summary['absent']++;
                    break;
            }
            $summary['overtime_hours'] += (float) $r['overtime_hours'];
            $summary['working_hours'] += (float) $r['working_hours'];
        }
        return $summary;
    }
}
