<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Core\Auth;

class TargetAudit extends Model
{
    protected static string $table = 'target_audits';

    public static function record(int $targetId, ?float $old, ?float $new, ?string $reason): void
    {
        self::db()->insert(
            'INSERT INTO target_audits (target_id, old_value, new_value, changed_by, reason, created_at)
             VALUES (?, ?, ?, ?, ?, ?)',
            [$targetId, $old, $new, Auth::id(), $reason, now()]
        );
    }

    public static function forTarget(int $targetId): array
    {
        return self::db()->select(
            "SELECT a.*, u.name AS changed_by_name FROM target_audits a
             LEFT JOIN users u ON u.id = a.changed_by
             WHERE a.target_id = ? ORDER BY a.id DESC",
            [$targetId]
        );
    }
}
