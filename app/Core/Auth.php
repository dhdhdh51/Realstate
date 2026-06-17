<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\User;
use App\Models\Permission;

class Auth
{
    protected static ?array $user = null;
    protected static ?array $permissionCache = null;

    public static function attempt(string $email, string $password): bool
    {
        $user = User::findBy('email', strtolower(trim($email)));
        if (!$user || (int) $user['is_active'] !== 1) {
            return false;
        }
        if (!password_verify($password, $user['password'])) {
            return false;
        }
        self::login($user);
        return true;
    }

    public static function login(array $user): void
    {
        Session::put('user_id', (int) $user['id']);
        Session::put('user_role', $user['role'] ?? null);
        self::$user = $user;
        self::$permissionCache = null;
        // Touch last login
        User::update((int) $user['id'], ['last_login_at' => now()]);
    }

    public static function logout(): void
    {
        Session::forget('user_id');
        Session::forget('user_role');
        self::$user = null;
        self::$permissionCache = null;
    }

    public static function check(): bool
    {
        return Session::has('user_id');
    }

    public static function id(): ?int
    {
        $id = Session::get('user_id');
        return $id !== null ? (int) $id : null;
    }

    public static function user(): ?array
    {
        if (self::$user !== null) {
            return self::$user;
        }
        $id = self::id();
        if ($id === null) {
            return null;
        }
        self::$user = User::find($id);
        return self::$user;
    }

    public static function roleSlug(): ?string
    {
        $user = self::user();
        if (!$user) {
            return null;
        }
        $role = \App\Models\Role::find((int) $user['role_id']);
        return $role['slug'] ?? null;
    }

    public static function isBoss(): bool
    {
        return self::roleSlug() === 'super_admin';
    }

    /**
     * Permission check. Super admin bypasses all checks.
     */
    public static function can(string $permission): bool
    {
        if (!self::check()) {
            return false;
        }
        if (self::isBoss()) {
            return true;
        }
        $perms = self::permissions();
        return in_array($permission, $perms, true);
    }

    /** @return array<int,string> permission slugs */
    public static function permissions(): array
    {
        if (self::$permissionCache !== null) {
            return self::$permissionCache;
        }
        $user = self::user();
        if (!$user) {
            return self::$permissionCache = [];
        }
        self::$permissionCache = Permission::forRole((int) $user['role_id']);
        // User-specific overrides (granted)
        $extra = Permission::forUser((int) $user['id']);
        self::$permissionCache = array_values(array_unique(array_merge(self::$permissionCache, $extra)));
        return self::$permissionCache;
    }

    public static function departmentId(): ?int
    {
        $user = self::user();
        if (!$user) {
            return null;
        }
        $emp = \App\Models\Employee::findBy('user_id', (int) $user['id']);
        return $emp ? (int) $emp['department_id'] : null;
    }

    public static function employee(): ?array
    {
        $user = self::user();
        if (!$user) {
            return null;
        }
        return \App\Models\Employee::findBy('user_id', (int) $user['id']);
    }
}
