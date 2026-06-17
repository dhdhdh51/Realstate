<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class FaceTemplate extends Model
{
    protected static string $table = 'face_templates';
    protected static array $fillable = ['employee_id', 'template', 'image_path', 'enrolled_by', 'is_active'];

    public static function activeFor(int $employeeId): ?array
    {
        return self::query()->where('employee_id', $employeeId)->where('is_active', 1)->first();
    }

    public static function deactivateFor(int $employeeId): void
    {
        self::db()->execute('UPDATE face_templates SET is_active = 0 WHERE employee_id = ?', [$employeeId]);
    }
}
