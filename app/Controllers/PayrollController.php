<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Response;
use App\Models\Payroll;
use App\Models\Employee;
use App\Models\SalarySlipLog;
use App\Models\Setting;
use App\Services\PayrollService;
use App\Services\SimplePdf;

class PayrollController extends Controller
{
    public function index(): void
    {
        $month = (int) $this->request->input('month', date('n'));
        $year = (int) $this->request->input('year', date('Y'));
        $payrolls = Payroll::forPeriod($month, $year);

        $totals = ['gross' => 0.0, 'deductions' => 0.0, 'net' => 0.0];
        foreach ($payrolls as $p) {
            $totals['gross'] += (float) $p['gross_earnings'];
            $totals['deductions'] += (float) $p['total_deductions'];
            $totals['net'] += (float) $p['net_salary'];
        }

        $this->view('payroll/index', [
            'pageTitle' => 'Payroll',
            'active' => 'payroll',
            'payrolls' => $payrolls,
            'month' => $month,
            'year' => $year,
            'totals' => $totals,
            'canProcess' => can('payroll.process'),
            'canApprove' => can('payroll.approve'),
            'canUnlock' => can('payroll.unlock'),
        ]);
    }

    public function process(): void
    {
        $this->validateCsrf();
        $this->authorize('payroll.process');
        $month = (int) $this->request->input('month', date('n'));
        $year = (int) $this->request->input('year', date('Y'));
        $count = PayrollService::processMonth($month, $year, (int) Auth::id());
        $this->audit('process', 'Payroll', "Processed payroll for $month/$year ($count employees)");
        $this->flashSuccess("Payroll processed for $count employee(s).");
        $this->redirect('/payroll?month=' . $month . '&year=' . $year);
    }

    public function show(string $id): void
    {
        $payroll = Payroll::detail((int) $id);
        if (!$payroll) {
            Response::abort(404, 'Payroll not found.');
        }
        $this->guardSalaryAccess((int) $payroll['employee_id']);

        $this->view('payroll/show', [
            'pageTitle' => 'Payslip · ' . $payroll['full_name'],
            'active' => 'payroll',
            'payroll' => $payroll,
            'earnings' => json_decode($payroll['earnings'] ?: '{}', true),
            'deductions' => json_decode($payroll['deductions'] ?: '{}', true),
            'canApprove' => can('payroll.approve'),
            'canUnlock' => can('payroll.unlock'),
        ]);
    }

    public function approve(string $id): void
    {
        $this->validateCsrf();
        $this->authorize('payroll.approve');
        Payroll::update((int) $id, ['status' => 'Approved', 'approved_by' => Auth::id()]);
        $this->audit('approve', 'Payroll', "Approved payroll #$id");
        $this->flashSuccess('Payroll approved.');
        $this->back();
    }

    public function lock(string $id): void
    {
        $this->validateCsrf();
        $this->authorize('payroll.approve');
        Payroll::update((int) $id, ['status' => 'Locked', 'is_locked' => 1]);
        $this->audit('lock', 'Payroll', "Locked payroll #$id");
        $this->flashSuccess('Payroll locked.');
        $this->back();
    }

    public function unlock(string $id): void
    {
        $this->validateCsrf();
        $this->authorize('payroll.unlock');
        $reason = $this->request->input('reason', 'No reason provided');
        Payroll::update((int) $id, ['status' => 'Approved', 'is_locked' => 0, 'remarks' => 'Unlocked: ' . $reason]);
        $this->audit('unlock', 'Payroll', "Unlocked payroll #$id", ['reason' => $reason]);
        $this->flashSuccess('Payroll unlocked.');
        $this->back();
    }

    public function mySlips(): void
    {
        $employee = Auth::employee();
        $payrolls = $employee ? Payroll::forEmployee((int) $employee['id']) : [];
        $this->view('payroll/my_slips', [
            'pageTitle' => 'My Salary Slips',
            'active' => 'salary',
            'payrolls' => $payrolls,
            'employee' => $employee,
        ]);
    }

    public function slip(string $id): void
    {
        $payroll = Payroll::detail((int) $id);
        if (!$payroll) {
            Response::abort(404, 'Payroll not found.');
        }
        $this->guardSalaryAccess((int) $payroll['employee_id']);

        // Log every download / view
        SalarySlipLog::record((int) $id);
        $this->audit('download', 'Payroll', "Generated salary slip #$id");

        $brand = Setting::branding();
        $earnings = json_decode($payroll['earnings'] ?: '{}', true);
        $deductions = json_decode($payroll['deductions'] ?: '{}', true);

        if ($this->request->input('format') === 'pdf') {
            $this->renderPdf($payroll, $earnings, $deductions, $brand);
            return;
        }

        $this->view('payroll/slip', [
            'payroll' => $payroll,
            'earnings' => $earnings,
            'deductions' => $deductions,
            'brand' => $brand,
            'verifyCode' => $this->verifyCode((int) $id),
        ], null); // no layout, standalone print page
    }

    private function renderPdf(array $p, array $earnings, array $deductions, array $brand): void
    {
        $pdf = new SimplePdf();
        $maroon = $this->hexToRgb($brand['primary_color']);
        $gold = $this->hexToRgb($brand['accent_color']);
        $W = $pdf->width();
        $monthName = date('F Y', mktime(0, 0, 0, (int) $p['month'], 1, (int) $p['year']));

        // Header band
        $pdf->rect(0, 0, $W, 70, $maroon);
        $pdf->text(40, 24, $brand['company_name'], 18, true, [255, 255, 255]);
        $pdf->text(40, 46, trim(($brand['company_address'] ?: '')), 8, false, [240, 220, 220]);
        $pdf->textRight($W - 40, 26, 'SALARY SLIP', 13, true, $gold);
        $pdf->textRight($W - 40, 46, $monthName, 9, false, [255, 255, 255]);

        $y = 92;
        if ($brand['gst_number'] || $brand['rera_number']) {
            $pdf->text(40, $y, 'GST: ' . ($brand['gst_number'] ?: '-') . '    RERA: ' . ($brand['rera_number'] ?: '-'), 8, false, [120, 120, 120]);
            $y += 16;
        }

        // Employee block
        $pdf->rect(40, $y, $W - 80, 1, [220, 220, 220]);
        $y += 12;
        $col2 = $W / 2 + 20;
        $rows = [
            ['Employee Name', $p['full_name'], 'Employee Code', $p['employee_code']],
            ['Designation', (string) ($p['designation'] ?? '-'), 'Department', (string) ($p['department_name'] ?? '-')],
            ['PAN', (string) ($p['pan'] ?? '-'), 'Bank A/C', (string) ($p['bank_account_number'] ?? '-')],
            ['Paid Days', $p['paid_days'] . ' / ' . $p['total_days'], 'LOP / Absent', (string) $p['absent_days']],
        ];
        foreach ($rows as $r) {
            $pdf->text(40, $y, $r[0], 8, false, [120, 120, 120]);
            $pdf->text(140, $y, $r[1], 9, true);
            $pdf->text($col2, $y, $r[2], 8, false, [120, 120, 120]);
            $pdf->text($col2 + 100, $y, $r[3], 9, true);
            $y += 18;
        }

        $y += 6;
        // Earnings / Deductions headers
        $pdf->rect(40, $y, ($W - 80), 22, [245, 240, 240]);
        $pdf->text(48, $y + 6, 'EARNINGS', 9, true, $maroon);
        $pdf->textRight($col2 - 20, $y + 6, 'AMOUNT', 9, true, $maroon);
        $pdf->text($col2, $y + 6, 'DEDUCTIONS', 9, true, $maroon);
        $pdf->textRight($W - 48, $y + 6, 'AMOUNT', 9, true, $maroon);
        $y += 30;

        $eKeys = array_keys($earnings);
        $dKeys = array_keys($deductions);
        $maxRows = max(count($eKeys), count($dKeys));
        $startY = $y;
        for ($i = 0; $i < $maxRows; $i++) {
            if (isset($eKeys[$i])) {
                $pdf->text(48, $y, $eKeys[$i], 9);
                $pdf->textRight($col2 - 20, $y, number_format((float) $earnings[$eKeys[$i]], 2), 9);
            }
            if (isset($dKeys[$i])) {
                $pdf->text($col2, $y, $dKeys[$i], 9);
                $pdf->textRight($W - 48, $y, number_format((float) $deductions[$dKeys[$i]], 2), 9);
            }
            $y += 18;
        }
        $y += 4;
        $pdf->line(40, $y, $W - 40, $y);
        $y += 10;
        $pdf->text(48, $y, 'Gross Earnings', 9, true);
        $pdf->textRight($col2 - 20, $y, number_format((float) $p['gross_earnings'], 2), 9, true);
        $pdf->text($col2, $y, 'Total Deductions', 9, true);
        $pdf->textRight($W - 48, $y, number_format((float) $p['total_deductions'], 2), 9, true);
        $y += 24;

        // Net salary band
        $pdf->rect(40, $y, $W - 80, 30, $maroon);
        $pdf->text(48, $y + 9, 'NET SALARY', 11, true, [255, 255, 255]);
        $pdf->textRight($W - 48, $y + 9, ($brand['currency_symbol'] ?: 'Rs.') . ' ' . number_format((float) $p['net_salary'], 2), 12, true, $gold);
        $y += 44;

        $pdf->text(40, $y, 'In Words: ' . str_money_words((float) $p['net_salary']), 9, true);
        $y += 30;

        // Signature + verify
        $pdf->text(40, $y, 'Verification Code: ' . $this->verifyCode((int) $p['id']), 8, false, [120, 120, 120]);
        $pdf->textRight($W - 40, $y + 20, 'Authorised Signatory', 9, true);
        $pdf->line($W - 200, $y + 16, $W - 40, $y + 16);

        $y += 50;
        $pdf->line(40, $y, $W - 40, $y);
        $pdf->text(40, $y + 8, $brand['salary_slip_footer'] ?: '', 7.5, false, [130, 130, 130]);

        $filename = 'SalarySlip-' . $p['employee_code'] . '-' . $p['month'] . $p['year'] . '.pdf';
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo $pdf->output();
        exit;
    }

    private function verifyCode(int $payrollId): string
    {
        $key = (string) \App\Core\Env::get('APP_KEY', 'resuite');
        return strtoupper(substr(hash_hmac('sha256', 'payroll:' . $payrollId, $key), 0, 12));
    }

    private function hexToRgb(string $hex): array
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }

    /**
     * Enforce salary slip access rules:
     *  - employee/agent: own only
     *  - manager: team (if can salary.view_all not required; they need own at least)
     *  - hr / boss / salary.view_all: everyone
     */
    private function guardSalaryAccess(int $employeeId): void
    {
        if (Auth::isBoss() || can('salary.view_all')) {
            return;
        }
        $myEmp = Auth::employee();
        $myEmpId = $myEmp ? (int) $myEmp['id'] : 0;

        if ($employeeId === $myEmpId) {
            return; // own slip
        }

        // Manager viewing team member (requires payroll.view permission too)
        if (Auth::roleSlug() === 'manager' && can('payroll.view')) {
            $target = Employee::find($employeeId);
            if ($target && (int) $target['department_id'] === (int) Auth::departmentId()) {
                return;
            }
        }

        Response::abort(403, 'You can only view your own salary slips.');
    }
}
