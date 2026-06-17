<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Shift extends Model
{
    protected static string $table = 'shifts';
    protected static array $fillable = [
        'name', 'start_time', 'end_time', 'checkin_grace', 'checkout_grace',
        'lunch_start', 'lunch_end', 'weekly_offs', 'min_full_day_hours', 'min_half_day_hours',
        'overtime_eligible', 'field_attendance_allowed', 'gps_required',
        'office_location', 'office_lat', 'office_lng', 'geofence_radius', 'is_active',
    ];

    public static function active(): array
    {
        return self::query()->where('is_active', 1)->orderBy('name')->get();
    }
}
