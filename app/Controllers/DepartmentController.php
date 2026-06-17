<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Department;
use App\Models\Employee;
use App\Core\Response;

class DepartmentController extends Controller
{
    public function index(): void
    {
        $this->view('departments/index', [
            'pageTitle' => 'Departments',
            'active' => 'departments',
            'departments' => Department::withManager(),
            'employees' => Employee::all('full_name'),
            'canManage' => can('departments.manage'),
        ]);
    }

    public function store(): void
    {
        $this->validateCsrf();
        $name = trim((string) $this->request->input('name'));
        if ($name === '') {
            $this->flashError('Department name is required.');
            $this->back();
        }
        $id = Department::create([
            'name' => $name,
            'code' => $this->request->input('code'),
            'description' => $this->request->input('description'),
            'manager_id' => $this->request->input('manager_id') ?: null,
            'is_active' => 1,
        ]);
        $this->audit('create', 'Departments', "Created department: $name", ['id' => $id]);
        $this->flashSuccess('Department created.');
        $this->back();
    }

    public function update(string $id): void
    {
        $this->validateCsrf();
        $dept = Department::find((int) $id);
        if (!$dept) {
            Response::abort(404, 'Department not found.');
        }
        Department::update((int) $id, [
            'name' => trim((string) $this->request->input('name')),
            'code' => $this->request->input('code'),
            'description' => $this->request->input('description'),
            'manager_id' => $this->request->input('manager_id') ?: null,
            'is_active' => (int) $this->request->input('is_active', 1),
        ]);
        $this->audit('update', 'Departments', "Updated department: {$dept['name']}");
        $this->flashSuccess('Department updated.');
        $this->back();
    }

    public function destroy(string $id): void
    {
        $this->validateCsrf();
        $dept = Department::find((int) $id);
        if (!$dept) {
            Response::abort(404, 'Department not found.');
        }
        if (Employee::query()->where('department_id', (int) $id)->count() > 0) {
            $this->flashError('Cannot delete a department that has employees assigned. Reassign them first.');
            $this->back();
        }
        Department::delete((int) $id);
        $this->audit('delete', 'Departments', "Deleted department: {$dept['name']}");
        $this->flashSuccess('Department deleted.');
        $this->back();
    }
}
