<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Core\Database;

class Permission extends Model
{
    protected static string $table = 'permissions';
    protected static array $fillable = ['name', 'slug', 'module', 'description'];

    /** @return array<int,string> permission slugs assigned to a role */
    public static function forRole(int $roleId): array
    {
        $rows = Database::instance()->select(
            "SELECT p.slug FROM permissions p
             INNER JOIN role_permissions rp ON rp.permission_id = p.id
             WHERE rp.role_id = ?",
            [$roleId]
        );
        return array_column($rows, 'slug');
    }

    /** @return array<int,string> permission slugs granted directly to a user */
    public static function forUser(int $userId): array
    {
        $rows = Database::instance()->select(
            "SELECT p.slug FROM permissions p
             INNER JOIN user_permissions up ON up.permission_id = p.id
             WHERE up.user_id = ? AND up.granted = 1",
            [$userId]
        );
        return array_column($rows, 'slug');
    }

    public static function syncRole(int $roleId, array $permissionIds): void
    {
        $db = Database::instance();
        $db->execute('DELETE FROM role_permissions WHERE role_id = ?', [$roleId]);
        foreach ($permissionIds as $pid) {
            $db->insert(
                'INSERT INTO role_permissions (role_id, permission_id, created_at, updated_at) VALUES (?, ?, ?, ?)',
                [$roleId, (int) $pid, now(), now()]
            );
        }
    }

    /** @return array<string,array<int,array>> grouped by module */
    public static function grouped(): array
    {
        $rows = self::all('module');
        $grouped = [];
        foreach ($rows as $row) {
            $grouped[$row['module']][] = $row;
        }
        return $grouped;
    }

    public static function idsForRole(int $roleId): array
    {
        $rows = Database::instance()->select(
            'SELECT permission_id FROM role_permissions WHERE role_id = ?',
            [$roleId]
        );
        return array_map('intval', array_column($rows, 'permission_id'));
    }
}
