<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Response;
use App\Models\Leave;
use App\Models\LeaveType;
use App\Models\LeaveBalance;
use App\Models\Employee;

class LeaveController extends Controller
{
    public function index(): void
    {
        $employee = Auth::employee();
        if (!$employee) {
            $this->flashError('Your login is not linked to an employee profile.');
            $this->redirect('/dashboard');
        }
        $empId = (int) $employee['id'];

        // Ensure balances exist for active leave types
        $year = (int) date('Y');
        foreach (LeaveType::active() as $type) {
            LeaveBalance::ensure($empId, (int) $type['id'], $year, (float) $type['annual_quota']);
        }

        $this->view('leaves/index', [
            'pageTitle' => 'My Leave',
            'active' => 'leaves',
            'employee' => $employee,
            'types' => LeaveType::active(),
            'balances' => LeaveBalance::forEmployee($empId, $year),
            'leaves' => Leave::forEmployee($empId),
        ]);
    }

    public function store(): void
    {
        $this->validateCsrf();
        $employee = Auth::employee();
        if (!$employee) {
            Response::abort(403, 'No employee profile linked.');
        }
        $from = $this->request->input('from_date');
        $to = $this->request->input('to_date');
        if (!$from || !$to || strtotime($to) < strtotime($from)) {
            $this->flashError('Please choose a valid date range.');
            $this->back();
        }
        $days = (strtotime($to) - strtotime($from)) / 86400 + 1;

        Leave::create([
            'employee_id' => (int) $employee['id'],
            'leave_type_id' => (int) $this->request->input('leave_type_id'),
            'from_date' => $from,
            'to_date' => $to,
            'days' => $days,
            'reason' => $this->request->input('reason'),
            'status' => 'Pending',
            'applied_at' => now(),
        ]);
        $this->audit('apply', 'Leave', "Applied for $days day(s) leave from $from");
        $this->flashSuccess('Leave application submitted.');
        $this->back();
    }

    public function manage(): void
    {
        // Managers see only their department; HR/Boss see all
        $where = [];
        if (Auth::roleSlug() === 'manager' && !Auth::isBoss()) {
            $deptId = Auth::departmentId();
            $teamIds = array_column(Employee::inDepartment((int) $deptId), 'id');
            $all = Leave::withDetails();
            $leaves = array_values(array_filter($all, fn ($l) => in_array((int) $l['employee_id'], array_map('intval', $teamIds), true)));
        } else {
            $leaves = Leave::withDetails();
        }

        $this->view('leaves/manage', [
            'pageTitle' => 'Leave Approvals',
            'active' => 'leaves_manage',
            'leaves' => $leaves,
        ]);
    }

    public function approve(string $id): void
    {
        $this->validateCsrf();
        $leave = Leave::find((int) $id);
        if (!$leave) {
            Response::abort(404, 'Leave request not found.');
        }
        if ($leave['status'] === 'Approved') {
            $this->flashError('This leave is already approved.');
            $this->back();
        }

        Leave::update((int) $id, [
            'status' => 'Approved',
            'hr_approved_by' => Auth::id(),
            'manager_approved_by' => $leave['manager_approved_by'] ?: Auth::id(),
            'approver_remarks' => $this->request->input('remarks'),
        ]);

        // Update leave balance usage
        LeaveBalance::ensure((int) $leave['employee_id'], (int) $leave['leave_type_id'], (int) date('Y', strtotime($leave['from_date'])), 0);
        LeaveBalance::addUsed((int) $leave['employee_id'], (int) $leave['leave_type_id'], (int) date('Y', strtotime($leave['from_date'])), (float) $leave['days']);

        $this->audit('approve', 'Leave', "Approved leave #$id");
        $this->flashSuccess('Leave approved. Attendance for those dates will be treated as Leave in payroll.');
        $this->back();
    }

    public function reject(string $id): void
    {
        $this->validateCsrf();
        $leave = Leave::find((int) $id);
        if (!$leave) {
            Response::abort(404, 'Leave request not found.');
        }
        Leave::update((int) $id, [
            'status' => 'Rejected',
            'hr_approved_by' => Auth::id(),
            'approver_remarks' => $this->request->input('remarks'),
        ]);
        $this->audit('reject', 'Leave', "Rejected leave #$id");
        $this->flashSuccess('Leave rejected.');
        $this->back();
    }
}
