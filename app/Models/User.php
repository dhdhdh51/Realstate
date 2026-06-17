<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class User extends Model
{
    protected static string $table = 'users';
    protected static array $fillable = [
        'name', 'email', 'password', 'role_id', 'phone', 'avatar', 'is_active', 'last_login_at',
    ];

    public static function createUser(array $data): int
    {
        if (!empty($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT);
        }
        if (!empty($data['email'])) {
            $data['email'] = strtolower(trim($data['email']));
        }
        return self::create($data);
    }

    public static function role(int $userId): ?array
    {
        $user = self::find($userId);
        return $user ? Role::find((int) $user['role_id']) : null;
    }

    public static function withRole(): array
    {
        return self::db()->select(
            "SELECT u.*, r.name AS role_name, r.slug AS role_slug
             FROM users u INNER JOIN roles r ON r.id = u.role_id
             ORDER BY u.name ASC"
        );
    }
}
