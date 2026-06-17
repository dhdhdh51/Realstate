<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Role extends Model
{
    protected static string $table = 'roles';
    protected static array $fillable = ['name', 'slug', 'description', 'is_system'];

    public const SUPER_ADMIN = 'super_admin';
    public const ADMIN = 'admin';
    public const HR = 'hr';
    public const MANAGER = 'manager';
    public const SALES_AGENT = 'sales_agent';
    public const EMPLOYEE = 'employee';

    public static function bySlug(string $slug): ?array
    {
        return self::findBy('slug', $slug);
    }
}
