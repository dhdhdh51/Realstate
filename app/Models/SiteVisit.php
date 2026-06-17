<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class SiteVisit extends Model
{
    protected static string $table = 'site_visits';
    protected static array $fillable = [
        'visit_code', 'lead_id', 'property_id', 'agent_id', 'scheduled_at', 'status',
        'check_in_lat', 'check_in_lng', 'checked_in_at', 'feedback', 'notes', 'photos', 'created_by',
    ];

    public static function nextCode(): string
    {
        $count = self::count() + 1;
        return 'SV' . date('y') . str_pad((string) $count, 5, '0', STR_PAD_LEFT);
    }

    public static function withDetails(array $filters = []): array
    {
        $sql = "SELECT sv.*, l.name AS lead_name, p.project_name, e.full_name AS agent_name
                FROM site_visits sv
                LEFT JOIN leads l ON l.id = sv.lead_id
                LEFT JOIN properties p ON p.id = sv.property_id
                LEFT JOIN employees e ON e.id = sv.agent_id";
        $clauses = [];
        $params = [];
        if (!empty($filters['agent_id'])) {
            $clauses[] = 'sv.agent_id = ?';
            $params[] = $filters['agent_id'];
        }
        if (!empty($filters['status'])) {
            $clauses[] = 'sv.status = ?';
            $params[] = $filters['status'];
        }
        if ($clauses) {
            $sql .= ' WHERE ' . implode(' AND ', $clauses);
        }
        $sql .= ' ORDER BY sv.scheduled_at DESC';
        return self::db()->select($sql, $params);
    }
}
