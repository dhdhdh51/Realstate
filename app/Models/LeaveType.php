<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class LeaveType extends Model
{
    protected static string $table = 'leave_types';
    protected static array $fillable = ['name', 'code', 'is_paid', 'annual_quota', 'is_active'];

    public static function active(): array
    {
        return self::query()->where('is_active', 1)->orderBy('name')->get();
    }
}
