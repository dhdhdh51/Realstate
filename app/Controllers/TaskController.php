<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Response;
use App\Models\Task;
use App\Models\Employee;

class TaskController extends Controller
{
    public function index(): void
    {
        $role = Auth::roleSlug();
        $employee = Auth::employee();

        if (Auth::isBoss() || in_array($role, ['admin', 'hr'], true)) {
            $tasks = Task::withDetails(['status' => $this->request->input('status')]);
        } elseif ($role === 'manager') {
            // department members' tasks
            $teamIds = array_map('intval', array_column(Employee::inDepartment((int) Auth::departmentId()), 'id'));
            $all = Task::withDetails([]);
            $tasks = array_values(array_filter($all, fn ($t) => in_array((int) $t['assigned_to'], $teamIds, true)));
        } else {
            $empId = $employee ? (int) $employee['id'] : -1;
            $tasks = Task::withDetails(['assigned_to' => $empId]);
        }

        $this->view('tasks/index', [
            'pageTitle' => 'Tasks',
            'active' => 'tasks',
            'tasks' => $tasks,
            'employees' => $this->assignable(),
            'canAssign' => can('tasks.assign'),
        ]);
    }

    public function store(): void
    {
        $this->validateCsrf();
        $this->authorize('tasks.assign');
        $id = Task::create([
            'title' => $this->request->input('title'),
            'description' => $this->request->input('description'),
            'type' => $this->request->input('type', 'Other'),
            'assigned_to' => $this->request->input('assigned_to') ?: null,
            'assigned_by' => Auth::id(),
            'priority' => $this->request->input('priority', 'Medium'),
            'due_date' => $this->request->input('due_date') ?: null,
            'status' => 'Pending',
        ]);
        $this->audit('create', 'Tasks', "Assigned task #$id");
        $this->flashSuccess('Task assigned.');
        $this->back();
    }

    public function updateStatus(string $id): void
    {
        $this->validateCsrf();
        $task = Task::find((int) $id);
        if (!$task) {
            Response::abort(404, 'Task not found.');
        }
        $status = $this->request->input('status', 'Pending');
        Task::update((int) $id, [
            'status' => $status,
            'completed_at' => $status === 'Completed' ? now() : null,
        ]);
        $this->flashSuccess('Task updated.');
        $this->back();
    }

    private function assignable(): array
    {
        if (Auth::roleSlug() === 'manager' && !Auth::isBoss()) {
            return Employee::inDepartment((int) Auth::departmentId());
        }
        return Employee::all('full_name');
    }
}
