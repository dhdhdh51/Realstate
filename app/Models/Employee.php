<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Employee extends Model
{
    protected static string $table = 'employees';
    protected static array $fillable = [
        'user_id', 'employee_code', 'full_name', 'photo', 'mobile', 'email', 'address',
        'dob', 'gender', 'joining_date', 'department_id', 'designation', 'manager_id',
        'shift_id', 'branch', 'employment_status', 'exit_date', 'pan', 'aadhaar',
        'bank_account_name', 'bank_account_number', 'bank_ifsc', 'bank_name',
        'emergency_contact_name', 'emergency_contact_phone',
    ];

    public static function withDetails(): array
    {
        return self::db()->select(
            "SELECT e.*, d.name AS department_name, s.name AS shift_name,
                    m.full_name AS manager_name
             FROM employees e
             LEFT JOIN departments d ON d.id = e.department_id
             LEFT JOIN shifts s ON s.id = e.shift_id
             LEFT JOIN employees m ON m.id = e.manager_id
             ORDER BY e.full_name ASC"
        );
    }

    public static function detail(int $id): ?array
    {
        return self::db()->selectOne(
            "SELECT e.*, d.name AS department_name, s.name AS shift_name,
                    m.full_name AS manager_name, u.email AS login_email, r.name AS role_name
             FROM employees e
             LEFT JOIN departments d ON d.id = e.department_id
             LEFT JOIN shifts s ON s.id = e.shift_id
             LEFT JOIN employees m ON m.id = e.manager_id
             LEFT JOIN users u ON u.id = e.user_id
             LEFT JOIN roles r ON r.id = u.role_id
             WHERE e.id = ?",
            [$id]
        );
    }

    public static function inDepartment(int $departmentId): array
    {
        return self::query()->where('department_id', $departmentId)->orderBy('full_name')->get();
    }

    public static function nextCode(): string
    {
        $count = self::count() + 1;
        return 'EMP' . str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }

    public static function shift(int $employeeId): ?array
    {
        $emp = self::find($employeeId);
        if (!$emp || !$emp['shift_id']) {
            return null;
        }
        return Shift::find((int) $emp['shift_id']);
    }
}
