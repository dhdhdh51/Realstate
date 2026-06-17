<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class PropertyImage extends Model
{
    protected static string $table = 'property_images';
    protected static array $fillable = ['property_id', 'file_path', 'is_primary'];

    public static function forProperty(int $propertyId): array
    {
        return self::query()->where('property_id', $propertyId)->orderBy('is_primary', 'DESC')->get();
    }
}
