<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Response;
use App\Models\Target;
use App\Models\TargetAudit;
use App\Models\Employee;
use App\Models\Department;

class TargetController extends Controller
{
    public function index(): void
    {
        $role = Auth::roleSlug();
        $employee = Auth::employee();

        if (Auth::isBoss() || can('targets.view_all')) {
            // Boss / admin / hr with permission: all targets
            $targets = Target::withDetails(['status' => $this->request->input('status')]);
            $scope = 'all';
        } elseif ($role === 'manager' || can('targets.view_team')) {
            // Manager: own department only
            $deptId = (int) Auth::departmentId();
            $targets = Target::withDetails(['department_id' => $deptId]);
            $scope = 'team';
        } else {
            // Employee / agent: own targets only
            $empId = $employee ? (int) $employee['id'] : -1;
            $targets = Target::withDetails(['employee_id' => $empId]);
            $scope = 'own';
        }

        $this->view('targets/index', [
            'pageTitle' => 'Sales Targets',
            'active' => 'targets',
            'targets' => $targets,
            'scope' => $scope,
            'canAssign' => can('targets.assign'),
            'summary' => $this->summarise($targets),
        ]);
    }

    public function create(): void
    {
        $this->view('targets/form', [
            'pageTitle' => 'Assign Target',
            'active' => 'targets',
            'employees' => $this->assignableEmployees(),
            'departments' => Department::active(),
        ]);
    }

    public function store(): void
    {
        $this->validateCsrf();
        $employeeId = (int) $this->request->input('employee_id');
        $this->guardAssign($employeeId);

        $employee = Employee::find($employeeId);
        $id = Target::create([
            'employee_id' => $employeeId,
            'department_id' => $employee['department_id'] ?? null,
            'assigned_by' => Auth::id(),
            'period_type' => $this->request->input('period_type', 'Monthly'),
            'category' => $this->request->input('category', 'Revenue'),
            'target_value' => (float) $this->request->input('target_value', 0),
            'achieved_value' => (float) $this->request->input('achieved_value', 0),
            'start_date' => $this->request->input('start_date', date('Y-m-01')),
            'end_date' => $this->request->input('end_date', date('Y-m-t')),
            'status' => 'Active',
            'notes' => $this->request->input('notes'),
        ]);
        TargetAudit::record($id, null, (float) $this->request->input('target_value', 0), 'Target created');
        $this->audit('create', 'Targets', "Assigned target to employee #$employeeId");
        $this->flashSuccess('Target assigned.');
        $this->redirect('/targets');
    }

    public function update(string $id): void
    {
        $this->validateCsrf();
        $target = Target::find((int) $id);
        if (!$target) {
            Response::abort(404, 'Target not found.');
        }
        $this->guardAssign((int) $target['employee_id']);

        $newValue = (float) $this->request->input('target_value', $target['target_value']);
        $achieved = (float) $this->request->input('achieved_value', $target['achieved_value']);
        $status = $this->request->input('status', $target['status']);

        if ((float) $target['target_value'] !== $newValue) {
            TargetAudit::record((int) $id, (float) $target['target_value'], $newValue, $this->request->input('reason', 'Target revised'));
        }

        Target::update((int) $id, [
            'target_value' => $newValue,
            'achieved_value' => $achieved,
            'status' => $status,
            'notes' => $this->request->input('notes', $target['notes']),
        ]);
        $this->audit('update', 'Targets', "Updated target #$id");
        $this->flashSuccess('Target updated.');
        $this->back();
    }

    public function destroy(string $id): void
    {
        $this->validateCsrf();
        $target = Target::find((int) $id);
        if (!$target) {
            Response::abort(404, 'Target not found.');
        }
        $this->guardAssign((int) $target['employee_id']);
        Target::delete((int) $id);
        $this->audit('delete', 'Targets', "Deleted target #$id");
        $this->flashSuccess('Target deleted.');
        $this->redirect('/targets');
    }

    private function assignableEmployees(): array
    {
        if (Auth::isBoss() || can('targets.view_all')) {
            return Employee::all('full_name');
        }
        // Manager: only own department
        return Employee::inDepartment((int) Auth::departmentId());
    }

    private function guardAssign(int $employeeId): void
    {
        if (Auth::isBoss() || can('targets.view_all')) {
            return;
        }
        if (Auth::roleSlug() === 'manager') {
            $emp = Employee::find($employeeId);
            if (!$emp || (int) $emp['department_id'] !== (int) Auth::departmentId()) {
                Response::abort(403, 'Managers can only assign targets to their own department.');
            }
            return;
        }
        Response::abort(403, 'You are not allowed to assign targets.');
    }

    private function summarise(array $targets): array
    {
        $total = 0.0;
        $achieved = 0.0;
        foreach ($targets as $t) {
            $total += (float) $t['target_value'];
            $achieved += (float) $t['achieved_value'];
        }
        return [
            'count' => count($targets),
            'total' => $total,
            'achieved' => $achieved,
            'pct' => $total > 0 ? round($achieved / $total * 100, 1) : 0,
        ];
    }
}
