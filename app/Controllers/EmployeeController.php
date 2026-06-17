<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Employee;
use App\Models\Department;
use App\Models\Shift;
use App\Models\Role;
use App\Models\User;
use App\Models\EmployeeDocument;
use App\Models\SalaryStructure;
use App\Models\FaceTemplate;
use App\Services\Upload;

class EmployeeController extends Controller
{
    public function index(): void
    {
        // Managers only see their own department
        if (Auth::roleSlug() === 'manager' && !Auth::isBoss()) {
            $deptId = Auth::departmentId();
            $employees = $deptId ? $this->withDetailsScoped($deptId) : [];
        } else {
            $employees = Employee::withDetails();
        }

        $this->view('employees/index', [
            'pageTitle' => 'Employees',
            'active' => 'employees',
            'employees' => $employees,
            'departments' => Department::active(),
        ]);
    }

    public function create(): void
    {
        $this->view('employees/form', [
            'pageTitle' => 'Add Employee',
            'active' => 'employees',
            'employee' => null,
            'departments' => Department::active(),
            'shifts' => Shift::active(),
            'managers' => Employee::all('full_name'),
            'roles' => Role::all('name'),
            'nextCode' => Employee::nextCode(),
        ]);
    }

    public function store(): void
    {
        $this->validateCsrf();
        $data = $this->request->all();

        $v = Validator::make($data, [
            'full_name' => 'required|min:2',
            'employee_code' => 'required|unique:employees,employee_code',
            'mobile' => 'required',
        ]);
        if ($v->fails()) {
            $v->flash();
            $this->flashError('Please correct the highlighted fields.');
            $this->back();
        }

        $db = Database::instance();
        $db->beginTransaction();
        try {
            // Optional login account
            $userId = null;
            if (!empty($data['create_login']) && !empty($data['email']) && !empty($data['login_password'])) {
                if (User::findBy('email', strtolower(trim($data['email'])))) {
                    throw new \RuntimeException('A user account with that email already exists.');
                }
                $userId = User::createUser([
                    'name' => $data['full_name'],
                    'email' => $data['email'],
                    'password' => $data['login_password'],
                    'role_id' => (int) ($data['role_id'] ?? 0) ?: Role::bySlug('employee')['id'],
                    'phone' => $data['mobile'] ?? null,
                    'is_active' => 1,
                ]);
            }

            $photo = null;
            $file = $this->request->file('photo');
            if ($file && !empty($file['name'])) {
                $photo = Upload::image($file, 'employees');
            }

            $empId = Employee::create($this->employeeData($data) + ['user_id' => $userId, 'photo' => $photo]);
            $db->commit();

            $this->audit('create', 'Employees', "Created employee: {$data['full_name']}", ['id' => $empId]);
            $this->flashSuccess('Employee created successfully.');
            $this->redirect('/employees/' . $empId);
        } catch (\Throwable $e) {
            $db->rollBack();
            $this->flashError('Could not create employee: ' . $e->getMessage());
            $this->back();
        }
    }

    public function show(string $id): void
    {
        $employee = Employee::detail((int) $id);
        if (!$employee) {
            Response::abort(404, 'Employee not found.');
        }
        $this->guardDepartment((int) $employee['department_id']);

        $this->view('employees/show', [
            'pageTitle' => $employee['full_name'],
            'active' => 'employees',
            'employee' => $employee,
            'documents' => EmployeeDocument::forEmployee((int) $id),
            'salary' => SalaryStructure::activeFor((int) $id),
            'shift' => $employee['shift_id'] ? Shift::find((int) $employee['shift_id']) : null,
            'face' => FaceTemplate::activeFor((int) $id),
            'canSalary' => can('payroll.process'),
            'canFace' => can('employees.face'),
            'canDocs' => can('employees.documents'),
        ]);
    }

    public function edit(string $id): void
    {
        $employee = Employee::find((int) $id);
        if (!$employee) {
            Response::abort(404, 'Employee not found.');
        }
        $this->view('employees/form', [
            'pageTitle' => 'Edit ' . $employee['full_name'],
            'active' => 'employees',
            'employee' => $employee,
            'departments' => Department::active(),
            'shifts' => Shift::active(),
            'managers' => array_filter(Employee::all('full_name'), fn ($e) => (int) $e['id'] !== (int) $id),
            'roles' => Role::all('name'),
            'nextCode' => $employee['employee_code'],
        ]);
    }

    public function update(string $id): void
    {
        $this->validateCsrf();
        $employee = Employee::find((int) $id);
        if (!$employee) {
            Response::abort(404, 'Employee not found.');
        }

        $data = $this->request->all();
        $payload = $this->employeeData($data);

        $file = $this->request->file('photo');
        if ($file && !empty($file['name'])) {
            $payload['photo'] = Upload::image($file, 'employees');
        }

        Employee::update((int) $id, $payload);
        $this->audit('update', 'Employees', "Updated employee: {$employee['full_name']}");
        $this->flashSuccess('Employee updated.');
        $this->redirect('/employees/' . $id);
    }

    public function uploadDocument(string $id): void
    {
        $this->validateCsrf();
        $employee = Employee::find((int) $id);
        if (!$employee) {
            Response::abort(404, 'Employee not found.');
        }
        $file = $this->request->file('document');
        if (!$file || empty($file['name'])) {
            $this->flashError('Please choose a file to upload.');
            $this->back();
        }
        try {
            $path = Upload::document($file, 'documents');
            EmployeeDocument::create([
                'employee_id' => (int) $id,
                'doc_type' => $this->request->input('doc_type', 'Other'),
                'file_path' => $path,
                'original_name' => $file['name'],
                'uploaded_by' => Auth::id(),
            ]);
            $this->audit('upload', 'Employees', "Uploaded document for {$employee['full_name']}");
            $this->flashSuccess('Document uploaded.');
        } catch (\RuntimeException $e) {
            $this->flashError($e->getMessage());
        }
        $this->back();
    }

    public function saveSalary(string $id): void
    {
        $this->validateCsrf();
        if (!Employee::find((int) $id)) {
            Response::abort(404, 'Employee not found.');
        }
        SalaryStructure::deactivateFor((int) $id);
        SalaryStructure::create([
            'employee_id' => (int) $id,
            'basic' => (float) $this->request->input('basic', 0),
            'hra' => (float) $this->request->input('hra', 0),
            'conveyance' => (float) $this->request->input('conveyance', 0),
            'medical' => (float) $this->request->input('medical', 0),
            'special_allowance' => (float) $this->request->input('special_allowance', 0),
            'other_allowance' => (float) $this->request->input('other_allowance', 0),
            'pf' => (float) $this->request->input('pf', 0),
            'esi' => (float) $this->request->input('esi', 0),
            'professional_tax' => (float) $this->request->input('professional_tax', 0),
            'tds' => (float) $this->request->input('tds', 0),
            'effective_from' => $this->request->input('effective_from', today()),
            'is_active' => 1,
        ]);
        $this->audit('update', 'Payroll', "Updated salary structure for employee #$id");
        $this->flashSuccess('Salary structure saved.');
        $this->back();
    }

    public function deactivate(string $id): void
    {
        $this->validateCsrf();
        $employee = Employee::find((int) $id);
        if (!$employee) {
            Response::abort(404, 'Employee not found.');
        }
        Employee::update((int) $id, [
            'employment_status' => $this->request->input('status', 'Resigned'),
            'exit_date' => $this->request->input('exit_date', today()),
        ]);
        if ($employee['user_id']) {
            User::update((int) $employee['user_id'], ['is_active' => 0]);
        }
        $this->audit('deactivate', 'Employees', "Deactivated employee: {$employee['full_name']}");
        $this->flashSuccess('Employee marked as ' . $this->request->input('status', 'Resigned') . '.');
        $this->back();
    }

    private function employeeData(array $data): array
    {
        return [
            'employee_code' => $data['employee_code'] ?? Employee::nextCode(),
            'full_name' => trim((string) ($data['full_name'] ?? '')),
            'mobile' => $data['mobile'] ?? null,
            'email' => $data['email'] ?? null,
            'address' => $data['address'] ?? null,
            'dob' => $data['dob'] ?? null,
            'gender' => $data['gender'] ?? null,
            'joining_date' => $data['joining_date'] ?? null,
            'department_id' => !empty($data['department_id']) ? (int) $data['department_id'] : null,
            'designation' => $data['designation'] ?? null,
            'manager_id' => !empty($data['manager_id']) ? (int) $data['manager_id'] : null,
            'shift_id' => !empty($data['shift_id']) ? (int) $data['shift_id'] : null,
            'branch' => $data['branch'] ?? null,
            'employment_status' => $data['employment_status'] ?? 'Active',
            'pan' => $data['pan'] ?? null,
            'aadhaar' => $data['aadhaar'] ?? null,
            'bank_account_name' => $data['bank_account_name'] ?? null,
            'bank_account_number' => $data['bank_account_number'] ?? null,
            'bank_ifsc' => $data['bank_ifsc'] ?? null,
            'bank_name' => $data['bank_name'] ?? null,
            'emergency_contact_name' => $data['emergency_contact_name'] ?? null,
            'emergency_contact_phone' => $data['emergency_contact_phone'] ?? null,
        ];
    }

    private function guardDepartment(?int $departmentId): void
    {
        if (Auth::isBoss()) {
            return;
        }
        if (Auth::roleSlug() === 'manager') {
            $mine = Auth::departmentId();
            if ($mine && $departmentId && $mine !== $departmentId) {
                Response::abort(403, 'You can only view employees in your own department.');
            }
        }
    }

    private function withDetailsScoped(int $departmentId): array
    {
        return Database::instance()->select(
            "SELECT e.*, d.name AS department_name, s.name AS shift_name, m.full_name AS manager_name
             FROM employees e
             LEFT JOIN departments d ON d.id = e.department_id
             LEFT JOIN shifts s ON s.id = e.shift_id
             LEFT JOIN employees m ON m.id = e.manager_id
             WHERE e.department_id = ?
             ORDER BY e.full_name",
            [$departmentId]
        );
    }
}
