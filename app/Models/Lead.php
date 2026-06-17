<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Lead extends Model
{
    protected static string $table = 'leads';
    protected static array $fillable = [
        'lead_code', 'name', 'mobile', 'email', 'budget', 'preferred_location',
        'property_type', 'source', 'assigned_to', 'status', 'next_followup_date', 'notes', 'created_by',
    ];

    public const PIPELINE = [
        'New', 'Contacted', 'Interested', 'Follow Up', 'Site Visit Scheduled',
        'Site Visit Completed', 'Negotiation', 'Booking', 'Won', 'Lost',
    ];

    public const SOURCES = [
        'Website', 'Facebook Ads', 'Google Ads', 'WhatsApp', 'Walk-In',
        'Referral', 'MagicBricks', 'Housing', '99acres', 'Manual',
    ];

    public static function nextCode(): string
    {
        $count = self::count() + 1;
        return 'LD' . date('y') . str_pad((string) $count, 5, '0', STR_PAD_LEFT);
    }

    public static function findDuplicate(string $mobile, ?string $email = null): ?array
    {
        $q = self::query();
        if ($email) {
            $q->whereRaw('(mobile = ? OR email = ?)', [$mobile, $email]);
        } else {
            $q->where('mobile', $mobile);
        }
        return $q->first();
    }

    public static function withAgent(array $filters = []): array
    {
        $sql = "SELECT l.*, e.full_name AS agent_name
                FROM leads l LEFT JOIN employees e ON e.id = l.assigned_to";
        $clauses = [];
        $params = [];
        if (!empty($filters['assigned_to'])) {
            $clauses[] = 'l.assigned_to = ?';
            $params[] = $filters['assigned_to'];
        }
        if (!empty($filters['status'])) {
            $clauses[] = 'l.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['source'])) {
            $clauses[] = 'l.source = ?';
            $params[] = $filters['source'];
        }
        if (!empty($filters['department_id'])) {
            $clauses[] = 'e.department_id = ?';
            $params[] = $filters['department_id'];
        }
        if ($clauses) {
            $sql .= ' WHERE ' . implode(' AND ', $clauses);
        }
        $sql .= ' ORDER BY l.id DESC';
        return self::db()->select($sql, $params);
    }

    public static function detail(int $id): ?array
    {
        return self::db()->selectOne(
            "SELECT l.*, e.full_name AS agent_name FROM leads l
             LEFT JOIN employees e ON e.id = l.assigned_to WHERE l.id = ?",
            [$id]
        );
    }

    public static function pipelineCounts(array $filter = []): array
    {
        $sql = "SELECT status, COUNT(*) AS c FROM leads";
        $params = [];
        if (!empty($filter['assigned_to'])) {
            $sql .= ' WHERE assigned_to = ?';
            $params[] = $filter['assigned_to'];
        }
        $sql .= ' GROUP BY status';
        $rows = self::db()->select($sql, $params);
        $out = array_fill_keys(self::PIPELINE, 0);
        foreach ($rows as $r) {
            $out[$r['status']] = (int) $r['c'];
        }
        return $out;
    }
}
