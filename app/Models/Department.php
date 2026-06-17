<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Department extends Model
{
    protected static string $table = 'departments';
    protected static array $fillable = ['name', 'code', 'description', 'manager_id', 'is_active'];

    public static function withManager(): array
    {
        return self::db()->select(
            "SELECT d.*, e.full_name AS manager_name,
                    (SELECT COUNT(*) FROM employees emp WHERE emp.department_id = d.id) AS employee_count
             FROM departments d
             LEFT JOIN employees e ON e.id = d.manager_id
             ORDER BY d.name ASC"
        );
    }

    public static function active(): array
    {
        return self::query()->where('is_active', 1)->orderBy('name')->get();
    }
}
