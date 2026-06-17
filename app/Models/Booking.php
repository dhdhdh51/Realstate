<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Booking extends Model
{
    protected static string $table = 'bookings';
    protected static array $fillable = [
        'booking_code', 'lead_id', 'property_id', 'customer_name', 'customer_mobile',
        'agent_id', 'total_amount', 'booking_amount', 'payment_schedule',
        'agreement_status', 'status', 'booking_date', 'created_by',
    ];

    public static function nextCode(): string
    {
        $count = self::count() + 1;
        return 'BK' . date('y') . str_pad((string) $count, 5, '0', STR_PAD_LEFT);
    }

    public static function withDetails(array $filters = []): array
    {
        $sql = "SELECT b.*, p.project_name, e.full_name AS agent_name,
                       (SELECT COALESCE(SUM(amount),0) FROM payments WHERE booking_id = b.id) AS collected
                FROM bookings b
                LEFT JOIN properties p ON p.id = b.property_id
                LEFT JOIN employees e ON e.id = b.agent_id";
        $clauses = [];
        $params = [];
        if (!empty($filters['agent_id'])) {
            $clauses[] = 'b.agent_id = ?';
            $params[] = $filters['agent_id'];
        }
        if (!empty($filters['status'])) {
            $clauses[] = 'b.status = ?';
            $params[] = $filters['status'];
        }
        if ($clauses) {
            $sql .= ' WHERE ' . implode(' AND ', $clauses);
        }
        $sql .= ' ORDER BY b.id DESC';
        return self::db()->select($sql, $params);
    }

    public static function detail(int $id): ?array
    {
        return self::db()->selectOne(
            "SELECT b.*, p.project_name, p.location, e.full_name AS agent_name, l.name AS lead_name
             FROM bookings b
             LEFT JOIN properties p ON p.id = b.property_id
             LEFT JOIN employees e ON e.id = b.agent_id
             LEFT JOIN leads l ON l.id = b.lead_id
             WHERE b.id = ?",
            [$id]
        );
    }
}
