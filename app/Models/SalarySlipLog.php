<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Core\Auth;

class SalarySlipLog extends Model
{
    protected static string $table = 'salary_slip_logs';

    public static function record(int $payrollId): void
    {
        self::db()->insert(
            'INSERT INTO salary_slip_logs (payroll_id, downloaded_by, ip, created_at) VALUES (?, ?, ?, ?)',
            [$payrollId, Auth::id(), $_SERVER['REMOTE_ADDR'] ?? null, now()]
        );
    }
}
