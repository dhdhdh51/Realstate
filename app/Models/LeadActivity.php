<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Core\Auth;

class LeadActivity extends Model
{
    protected static string $table = 'lead_activities';

    public static function add(int $leadId, string $type, ?string $description, array $extra = []): int
    {
        return self::db()->insert(
            'INSERT INTO lead_activities (lead_id, type, description, old_status, new_status, user_id, scheduled_at, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $leadId, $type, $description,
                $extra['old_status'] ?? null,
                $extra['new_status'] ?? null,
                Auth::id(),
                $extra['scheduled_at'] ?? null,
                now(),
            ]
        );
    }

    public static function timeline(int $leadId): array
    {
        return self::db()->select(
            "SELECT a.*, u.name AS user_name FROM lead_activities a
             LEFT JOIN users u ON u.id = a.user_id
             WHERE a.lead_id = ? ORDER BY a.id DESC",
            [$leadId]
        );
    }
}
