<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Employee;
use App\Models\SalaryStructure;
use App\Models\Attendance;
use App\Models\Payroll;
use App\Models\Commission;

/**
 * Generates attendance-based payroll for a given month/year.
 */
class PayrollService
{
    /**
     * Compute (without saving) the payroll figures for an employee.
     */
    public static function compute(int $employeeId, int $month, int $year): ?array
    {
        $structure = SalaryStructure::activeFor($employeeId);
        if (!$structure) {
            return null;
        }

        $daysInMonth = (int) date('t', mktime(0, 0, 0, $month, 1, $year));
        $summary = Attendance::monthSummary($employeeId, $month, $year);

        // Paid days from attendance; if no attendance records, assume full month (new joiners handled by HR)
        $paidDays = (float) $summary['paid_days'];
        if ($paidDays <= 0) {
            $paidDays = $daysInMonth; // fallback so salary is not zero when attendance not captured
        }
        $paidDays = min($paidDays, $daysInMonth);
        $ratio = $daysInMonth > 0 ? $paidDays / $daysInMonth : 1;

        // Prorate earnings by paid days
        $earnings = [
            'Basic' => round((float) $structure['basic'] * $ratio, 2),
            'HRA' => round((float) $structure['hra'] * $ratio, 2),
            'Conveyance' => round((float) $structure['conveyance'] * $ratio, 2),
            'Medical' => round((float) $structure['medical'] * $ratio, 2),
            'Special Allowance' => round((float) $structure['special_allowance'] * $ratio, 2),
            'Other Allowance' => round((float) $structure['other_allowance'] * $ratio, 2),
        ];

        // Overtime pay
        $otHours = (float) $summary['overtime_hours'];
        if ($otHours > 0) {
            $monthlyGross = SalaryStructure::grossEarnings($structure);
            $hourlyRate = $monthlyGross / ($daysInMonth * 8);
            $otRate = (float) setting('att_overtime_rate', 1.5);
            $earnings['Overtime'] = round($otHours * $hourlyRate * $otRate, 2);
        }

        // Approved commissions not yet added to payroll
        $commission = Commission::approvedUnpaidFor($employeeId);
        if ($commission > 0) {
            $earnings['Sales Commission'] = round($commission, 2);
        }

        $deductions = [
            'PF' => (float) $structure['pf'],
            'ESI' => (float) $structure['esi'],
            'Professional Tax' => (float) $structure['professional_tax'],
            'TDS' => (float) $structure['tds'],
        ];

        // Loss-of-pay for unpaid days already reflected via proration of earnings.
        $deductions = array_filter($deductions, fn ($v) => $v > 0);
        $earnings = array_filter($earnings, fn ($v) => $v > 0);

        $gross = array_sum($earnings);
        $totalDed = array_sum($deductions);
        $net = $gross - $totalDed;

        return [
            'employee_id' => $employeeId,
            'month' => $month,
            'year' => $year,
            'total_days' => $daysInMonth,
            'paid_days' => $paidDays,
            'present_days' => $summary['present'] + $summary['late'],
            'absent_days' => $summary['absent'],
            'leave_days' => $summary['leave'],
            'half_days' => $summary['half_day'],
            'overtime_hours' => $otHours,
            'earnings' => json_encode($earnings),
            'deductions' => json_encode($deductions),
            'gross_earnings' => round($gross, 2),
            'total_deductions' => round($totalDed, 2),
            'net_salary' => round($net, 2),
            '_earnings_arr' => $earnings,
            '_deductions_arr' => $deductions,
        ];
    }

    /**
     * Process payroll for all active employees with a salary structure.
     * Skips locked records. Returns count processed.
     */
    public static function processMonth(int $month, int $year, int $processedBy): int
    {
        $employees = Employee::query()->where('employment_status', 'Active')->get();
        $count = 0;

        foreach ($employees as $emp) {
            $data = self::compute((int) $emp['id'], $month, $year);
            if (!$data) {
                continue;
            }
            unset($data['_earnings_arr'], $data['_deductions_arr']);

            $existing = Payroll::existing((int) $emp['id'], $month, $year);
            if ($existing) {
                if ((int) $existing['is_locked'] === 1) {
                    continue; // never overwrite locked payroll
                }
                Payroll::update((int) $existing['id'], $data + ['status' => 'Draft', 'processed_by' => $processedBy]);
            } else {
                Payroll::create($data + ['status' => 'Draft', 'is_locked' => 0, 'processed_by' => $processedBy]);
            }
            // Mark commissions consumed
            Commission::db()->execute(
                "UPDATE commissions SET added_to_payroll = 1 WHERE employee_id = ? AND status = 'Approved' AND added_to_payroll = 0",
                [(int) $emp['id']]
            );
            $count++;
        }
        return $count;
    }
}
