<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class SalaryRevision extends Model
{
    protected static string $table = 'salary_revisions';
    protected static array $fillable = ['employee_id', 'old_gross', 'new_gross', 'effective_from', 'reason', 'approved_by'];

    public static function forEmployee(int $employeeId): array
    {
        return self::query()->where('employee_id', $employeeId)->orderBy('id', 'DESC')->get();
    }
}
