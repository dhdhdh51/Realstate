<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class SalaryStructure extends Model
{
    protected static string $table = 'salary_structures';
    protected static array $fillable = [
        'employee_id', 'basic', 'hra', 'conveyance', 'medical', 'special_allowance',
        'other_allowance', 'pf', 'esi', 'professional_tax', 'tds', 'effective_from', 'is_active',
    ];

    public static function activeFor(int $employeeId): ?array
    {
        return self::query()
            ->where('employee_id', $employeeId)
            ->where('is_active', 1)
            ->orderBy('effective_from', 'DESC')
            ->first();
    }

    public static function grossEarnings(array $s): float
    {
        return (float) $s['basic'] + (float) $s['hra'] + (float) $s['conveyance']
            + (float) $s['medical'] + (float) $s['special_allowance'] + (float) $s['other_allowance'];
    }

    public static function fixedDeductions(array $s): float
    {
        return (float) $s['pf'] + (float) $s['esi'] + (float) $s['professional_tax'] + (float) $s['tds'];
    }

    public static function deactivateFor(int $employeeId): void
    {
        self::db()->execute('UPDATE salary_structures SET is_active = 0 WHERE employee_id = ?', [$employeeId]);
    }
}
