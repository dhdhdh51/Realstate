<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Task extends Model
{
    protected static string $table = 'tasks';
    protected static array $fillable = [
        'title', 'description', 'type', 'assigned_to', 'assigned_by', 'lead_id',
        'priority', 'due_date', 'status', 'completed_at',
    ];

    public static function withDetails(array $filters = []): array
    {
        $sql = "SELECT t.*, e.full_name AS assignee_name, u.name AS assigned_by_name, l.name AS lead_name
                FROM tasks t
                LEFT JOIN employees e ON e.id = t.assigned_to
                LEFT JOIN users u ON u.id = t.assigned_by
                LEFT JOIN leads l ON l.id = t.lead_id";
        $clauses = [];
        $params = [];
        if (!empty($filters['assigned_to'])) {
            $clauses[] = 't.assigned_to = ?';
            $params[] = $filters['assigned_to'];
        }
        if (!empty($filters['status'])) {
            $clauses[] = 't.status = ?';
            $params[] = $filters['status'];
        }
        if ($clauses) {
            $sql .= ' WHERE ' . implode(' AND ', $clauses);
        }
        $sql .= " ORDER BY t.due_date IS NULL, t.due_date ASC";
        return self::db()->select($sql, $params);
    }
}
