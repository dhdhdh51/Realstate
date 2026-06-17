<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Response;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Employee;
use App\Models\Shift;
use App\Services\AttendanceService;

class AttendanceController extends Controller
{
    public function index(): void
    {
        $employee = Auth::employee();
        if (!$employee) {
            $this->flashError('Your login is not linked to an employee profile, so attendance cannot be marked.');
            $this->redirect('/dashboard');
        }
        $empId = (int) $employee['id'];
        $month = (int) $this->request->input('month', date('n'));
        $year = (int) $this->request->input('year', date('Y'));
        $shift = $employee['shift_id'] ? Shift::find((int) $employee['shift_id']) : null;

        $this->view('attendance/index', [
            'pageTitle' => 'My Attendance',
            'active' => 'attendance',
            'employee' => $employee,
            'shift' => $shift,
            'today' => Attendance::forDate($empId, today()),
            'dayContext' => AttendanceService::dayContext($employee, today()),
            'records' => Attendance::forMonth($empId, $month, $year),
            'summary' => Attendance::monthSummary($empId, $month, $year),
            'corrections' => AttendanceCorrection::forEmployee($empId),
            'month' => $month,
            'year' => $year,
        ]);
    }

    public function checkIn(): void
    {
        $this->validateCsrf();
        $employee = Auth::employee();
        if (!$employee) {
            Response::abort(403, 'No employee profile linked.');
        }
        $empId = (int) $employee['id'];

        if (Attendance::forDate($empId, today())) {
            $this->flashError('You have already checked in today.');
            $this->back();
        }

        $shift = $employee['shift_id'] ? Shift::find((int) $employee['shift_id']) : null;
        if (!$shift) {
            $this->flashError('No shift is assigned to you. Please contact HR.');
            $this->back();
        }

        $lat = $this->request->input('lat') !== null ? (float) $this->request->input('lat') : null;
        $lng = $this->request->input('lng') !== null ? (float) $this->request->input('lng') : null;
        $isField = (int) ($this->request->input('is_field') ? 1 : 0);
        $method = $this->request->input('method', 'Office');

        // Geofence validation (skipped for field attendance)
        if (!$isField) {
            [$within, $dist] = AttendanceService::checkGeofence($shift, $lat, $lng);
            if (!$within) {
                if (!$shift['field_attendance_allowed']) {
                    $this->flashError("You are outside the allowed office area (~{$dist}m away). Field attendance is not enabled for your shift.");
                    $this->back();
                }
                $isField = 1;
                $method = 'Field';
            }
        }

        // Field attendance requires a reason
        $reason = $this->request->input('reason');
        if ($isField && !$reason) {
            $this->flashError('Field attendance requires a reason.');
            $this->back();
        }

        $facePhoto = null;
        if ($this->request->input('photo')) {
            $facePhoto = \App\Services\Upload::base64Image($this->request->input('photo'), 'attendance');
        }

        $eval = AttendanceService::evaluateCheckIn($shift, now());
        Attendance::create([
            'employee_id' => $empId,
            'work_date' => today(),
            'check_in' => now(),
            'status' => $isField ? 'Field Attendance' : $eval['status'],
            'late_minutes' => $eval['late_minutes'],
            'method' => $isField ? 'Field' : $method,
            'check_in_lat' => $lat,
            'check_in_lng' => $lng,
            'is_field' => $isField,
            'face_verified' => (int) ($this->request->input('face_verified') ? 1 : 0),
            'photo' => $facePhoto,
            'reason' => $reason,
            'ip' => $this->request->ip(),
            'device' => substr($this->request->userAgent(), 0, 180),
        ]);

        $this->audit('check_in', 'Attendance', 'Checked in at ' . now());
        $msg = $eval['status'] === 'Late' ? 'Checked in (marked Late · ' . $eval['late_minutes'] . ' min).' : 'Checked in successfully.';
        $this->flashSuccess($msg);
        $this->back();
    }

    public function checkOut(): void
    {
        $this->validateCsrf();
        $employee = Auth::employee();
        if (!$employee) {
            Response::abort(403, 'No employee profile linked.');
        }
        $empId = (int) $employee['id'];
        $att = Attendance::forDate($empId, today());
        if (!$att || !$att['check_in']) {
            $this->flashError('You have not checked in today.');
            $this->back();
        }
        if ($att['check_out']) {
            $this->flashError('You have already checked out today.');
            $this->back();
        }

        $shift = $employee['shift_id'] ? Shift::find((int) $employee['shift_id']) : null;
        $lat = $this->request->input('lat') !== null ? (float) $this->request->input('lat') : null;
        $lng = $this->request->input('lng') !== null ? (float) $this->request->input('lng') : null;

        $update = ['check_out' => now(), 'check_out_lat' => $lat, 'check_out_lng' => $lng];
        if ($shift) {
            $eval = AttendanceService::evaluateCheckOut($shift, $att['check_in'], now());
            // Preserve a field-attendance label
            if (!$att['is_field']) {
                $update['status'] = $eval['status'];
            }
            $update['working_hours'] = $eval['working_hours'];
            $update['early_minutes'] = $eval['early_minutes'];
            $update['overtime_hours'] = $eval['overtime_hours'];
        }
        Attendance::update((int) $att['id'], $update);
        $this->audit('check_out', 'Attendance', 'Checked out at ' . now());
        $this->flashSuccess('Checked out successfully. Working hours recorded.');
        $this->back();
    }

    public function board(): void
    {
        $month = (int) $this->request->input('month', date('n'));
        $year = (int) $this->request->input('year', date('Y'));
        $this->view('attendance/board', [
            'pageTitle' => 'Attendance Board',
            'active' => 'attendance_board',
            'today' => Attendance::todayBoard(),
            'date' => today(),
        ]);
    }

    public function report(): void
    {
        $month = (int) $this->request->input('month', date('n'));
        $year = (int) $this->request->input('year', date('Y'));
        $employees = Employee::query()->where('employment_status', 'Active')->orderBy('full_name')->get();

        $rows = [];
        foreach ($employees as $emp) {
            $summary = Attendance::monthSummary((int) $emp['id'], $month, $year);
            $rows[] = $emp + $summary;
        }

        $this->view('attendance/report', [
            'pageTitle' => 'Attendance Report',
            'active' => 'attendance_board',
            'rows' => $rows,
            'month' => $month,
            'year' => $year,
        ]);
    }

    public function requestCorrection(): void
    {
        $this->validateCsrf();
        $employee = Auth::employee();
        if (!$employee) {
            Response::abort(403, 'No employee profile linked.');
        }
        AttendanceCorrection::create([
            'attendance_id' => $this->request->input('attendance_id') ?: null,
            'employee_id' => (int) $employee['id'],
            'work_date' => $this->request->input('work_date'),
            'requested_by' => Auth::id(),
            'requested_status' => $this->request->input('requested_status'),
            'requested_check_in' => $this->request->input('requested_check_in') ?: null,
            'requested_check_out' => $this->request->input('requested_check_out') ?: null,
            'reason' => $this->request->input('reason'),
            'status' => 'Pending',
        ]);
        $this->audit('correction_request', 'Attendance', 'Requested attendance correction for ' . $this->request->input('work_date'));
        $this->flashSuccess('Correction request submitted for approval.');
        $this->back();
    }

    public function corrections(): void
    {
        $this->view('attendance/corrections', [
            'pageTitle' => 'Attendance Corrections',
            'active' => 'attendance_board',
            'pending' => AttendanceCorrection::pending(),
        ]);
    }

    public function resolveCorrection(string $id): void
    {
        $this->validateCsrf();
        $correction = AttendanceCorrection::find((int) $id);
        if (!$correction) {
            Response::abort(404, 'Correction not found.');
        }
        $action = $this->request->input('action'); // approve | reject
        $remarks = $this->request->input('remarks');

        if ($action === 'approve') {
            // Apply to attendance
            $att = Attendance::forDate((int) $correction['employee_id'], $correction['work_date']);
            $payload = [
                'status' => $correction['requested_status'] ?: ($att['status'] ?? 'Present'),
                'check_in' => $correction['requested_check_in'] ?: ($att['check_in'] ?? null),
                'check_out' => $correction['requested_check_out'] ?: ($att['check_out'] ?? null),
                'approved_by' => Auth::id(),
            ];
            if ($att) {
                Attendance::update((int) $att['id'], $payload);
            } else {
                Attendance::create($payload + [
                    'employee_id' => (int) $correction['employee_id'],
                    'work_date' => $correction['work_date'],
                    'method' => 'Manual',
                ]);
            }
            AttendanceCorrection::update((int) $id, ['status' => 'Approved', 'approved_by' => Auth::id(), 'approver_remarks' => $remarks]);
            $this->flashSuccess('Correction approved and applied.');
        } else {
            AttendanceCorrection::update((int) $id, ['status' => 'Rejected', 'approved_by' => Auth::id(), 'approver_remarks' => $remarks]);
            $this->flashSuccess('Correction rejected.');
        }
        $this->audit($action, 'Attendance', "Resolved correction #$id");
        $this->back();
    }

    public function override(string $id): void
    {
        $this->validateCsrf();
        $att = Attendance::find((int) $id);
        if (!$att) {
            Response::abort(404, 'Attendance record not found.');
        }
        Attendance::update((int) $id, [
            'status' => $this->request->input('status', $att['status']),
            'approved_by' => Auth::id(),
            'reason' => $this->request->input('reason', $att['reason']),
        ]);
        $this->audit('override', 'Attendance', "Overrode attendance #$id to " . $this->request->input('status'));
        $this->flashSuccess('Attendance status overridden.');
        $this->back();
    }
}
