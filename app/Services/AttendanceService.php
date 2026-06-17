<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\Holiday;
use App\Models\Leave;

/**
 * Implements the automatic attendance marking rules:
 * Present / Late / Half Day / Absent / Early Checkout / Overtime / Leave / Weekly Off / Holiday / Field.
 */
class AttendanceService
{
    /**
     * Determine the contextual status of a day before check-in
     * (Holiday / Weekly Off / Leave). Returns null if a regular working day.
     */
    public static function dayContext(array $employee, string $date): ?string
    {
        if (Holiday::isHoliday($date)) {
            return 'Holiday';
        }
        $shift = $employee['shift_id'] ? Shift::find((int) $employee['shift_id']) : null;
        if ($shift) {
            $offs = array_map('trim', explode(',', (string) $shift['weekly_offs']));
            $weekday = date('l', strtotime($date));
            if (in_array($weekday, $offs, true)) {
                return 'Weekly Off';
            }
        }
        if (Leave::approvedForDate((int) $employee['id'], $date)) {
            return 'Leave';
        }
        return null;
    }

    /**
     * Compute status + metrics at check-in time.
     */
    public static function evaluateCheckIn(array $shift, string $checkInDateTime): array
    {
        $grace = (int) ($shift['checkin_grace'] ?? (int) setting('att_grace_minutes', 15));
        $startTs = strtotime(date('Y-m-d', strtotime($checkInDateTime)) . ' ' . $shift['start_time']);
        $checkTs = strtotime($checkInDateTime);

        $lateMinutes = 0;
        $status = 'Present';
        if ($checkTs > $startTs + $grace * 60) {
            $lateMinutes = (int) round(($checkTs - $startTs) / 60);
            $status = 'Late';
        }
        return ['status' => $status, 'late_minutes' => $lateMinutes];
    }

    /**
     * Compute final status + metrics at check-out time.
     */
    public static function evaluateCheckOut(array $shift, string $checkIn, string $checkOut): array
    {
        $minFull = (float) ($shift['min_full_day_hours'] ?? (float) setting('att_min_full_day_hours', 8));
        $minHalf = (float) ($shift['min_half_day_hours'] ?? (float) setting('att_min_half_day_hours', 4));

        $inTs = strtotime($checkIn);
        $outTs = strtotime($checkOut);
        $worked = max(0, ($outTs - $inTs) / 3600);

        // Subtract lunch break if defined
        if (!empty($shift['lunch_start']) && !empty($shift['lunch_end'])) {
            $lunch = (strtotime($shift['lunch_end']) - strtotime($shift['lunch_start'])) / 3600;
            if ($lunch > 0 && $worked > $lunch) {
                $worked -= $lunch;
            }
        }
        $worked = round($worked, 2);

        $endTs = strtotime(date('Y-m-d', $inTs) . ' ' . $shift['end_time']);
        $earlyMinutes = 0;
        $overtimeHours = 0.0;

        // Late check (re-evaluate)
        $checkin = self::evaluateCheckIn($shift, $checkIn);
        $status = $checkin['status'];

        if ($worked < $minHalf) {
            $status = 'Absent';
        } elseif ($worked < $minFull) {
            $status = 'Half Day';
        } else {
            // Full day worked
            if ($status !== 'Late') {
                $status = 'Present';
            }
        }

        // Early checkout
        if ($outTs < $endTs && $worked >= $minHalf && $worked < $minFull) {
            $earlyMinutes = (int) round(($endTs - $outTs) / 60);
            $status = 'Early Checkout';
        } elseif ($outTs < $endTs && $status === 'Present') {
            $earlyMinutes = (int) round(($endTs - $outTs) / 60);
        }

        // Overtime
        if (!empty($shift['overtime_eligible']) && $outTs > $endTs) {
            $overtimeHours = round(($outTs - $endTs) / 3600, 2);
            if ($overtimeHours >= 1 && $status === 'Present') {
                $status = 'Overtime';
            }
        }

        return [
            'status' => $status,
            'working_hours' => $worked,
            'late_minutes' => $checkin['late_minutes'],
            'early_minutes' => $earlyMinutes,
            'overtime_hours' => $overtimeHours,
        ];
    }

    /**
     * Haversine distance in metres between two coordinates.
     */
    public static function distanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earth = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return $earth * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /**
     * Validate geofence. Returns [withinFence(bool), distance(float|null)].
     */
    public static function checkGeofence(array $shift, ?float $lat, ?float $lng): array
    {
        if ($lat === null || $lng === null || empty($shift['office_lat']) || empty($shift['office_lng'])) {
            return [true, null]; // cannot validate -> allow
        }
        $dist = self::distanceMeters((float) $shift['office_lat'], (float) $shift['office_lng'], $lat, $lng);
        $radius = (int) ($shift['geofence_radius'] ?? 200);
        return [$dist <= $radius, round($dist)];
    }

    /**
     * Mark every active employee who has no attendance record today as Absent
     * (respecting weekly off / holiday / approved leave). Run via cron / console.
     */
    public static function markDailyAbsentees(?string $date = null): int
    {
        if ((string) setting('att_auto_absent', '1') !== '1') {
            return 0;
        }
        $date = $date ?? today();
        $count = 0;
        $employees = Employee::query()->where('employment_status', 'Active')->get();

        foreach ($employees as $emp) {
            if (Attendance::forDate((int) $emp['id'], $date)) {
                continue;
            }
            $context = self::dayContext($emp, $date);
            $status = $context ?? 'Absent';
            Attendance::create([
                'employee_id' => (int) $emp['id'],
                'work_date' => $date,
                'status' => $status,
                'method' => 'Manual',
            ]);
            $count++;
        }
        return $count;
    }

    /**
     * Count late marks in the current month for auto half-day / deduction rules.
     */
    public static function lateCountThisMonth(int $employeeId): int
    {
        $rows = Attendance::query()
            ->where('employee_id', $employeeId)
            ->where('status', 'Late')
            ->whereRaw('work_date >= ?', [date('Y-m-01')])
            ->count();
        return $rows;
    }
}
