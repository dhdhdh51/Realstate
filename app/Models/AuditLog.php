<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Core\Auth;

class AuditLog extends Model
{
    protected static string $table = 'audit_logs';

    public static function log(string $action, string $module, ?string $description = null, array $meta = []): void
    {
        try {
            self::db()->insert(
                'INSERT INTO audit_logs (user_id, action, module, description, meta, ip, user_agent, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    Auth::id(),
                    $action,
                    $module,
                    $description,
                    $meta ? json_encode($meta) : null,
                    $_SERVER['REMOTE_ADDR'] ?? null,
                    substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
                    now(),
                ]
            );
        } catch (\Throwable) {
            // Never let audit logging break the request.
        }
    }

    public static function recent(int $limit = 100): array
    {
        return self::db()->select(
            "SELECT a.*, u.name AS user_name FROM audit_logs a
             LEFT JOIN users u ON u.id = a.user_id
             ORDER BY a.id DESC LIMIT $limit"
        );
    }
}
