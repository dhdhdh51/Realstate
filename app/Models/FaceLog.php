<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Core\Auth;

class FaceLog extends Model
{
    protected static string $table = 'face_logs';

    public static function record(int $employeeId, string $action, string $result = 'success', ?float $confidence = null): void
    {
        self::db()->insert(
            'INSERT INTO face_logs (employee_id, action, result, confidence, performed_by, ip, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$employeeId, $action, $result, $confidence, Auth::id(), $_SERVER['REMOTE_ADDR'] ?? null, now()]
        );
    }

    public static function forEmployee(int $employeeId): array
    {
        return self::db()->select(
            "SELECT f.*, u.name AS performed_by_name FROM face_logs f
             LEFT JOIN users u ON u.id = f.performed_by
             WHERE f.employee_id = ? ORDER BY f.id DESC LIMIT 50",
            [$employeeId]
        );
    }
}
