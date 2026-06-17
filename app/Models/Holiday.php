<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Holiday extends Model
{
    protected static string $table = 'holidays';
    protected static array $fillable = ['title', 'holiday_date', 'type', 'is_active'];

    public static function isHoliday(string $date): ?array
    {
        return self::query()->where('holiday_date', $date)->where('is_active', 1)->first();
    }

    public static function forYear(int $year): array
    {
        return self::query()
            ->whereRaw('holiday_date BETWEEN ? AND ?', ["$year-01-01", "$year-12-31"])
            ->orderBy('holiday_date')
            ->get();
    }
}
