<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Property extends Model
{
    protected static string $table = 'properties';
    protected static array $fillable = [
        'project_name', 'property_type', 'location', 'city', 'price', 'size',
        'rera_number', 'amenities', 'description', 'brochure', 'map_lat', 'map_lng', 'status',
    ];

    public static function matchForLead(array $lead): array
    {
        $q = self::query()->where('status', 'Available');
        if (!empty($lead['property_type'])) {
            $q->where('property_type', $lead['property_type']);
        }
        if (!empty($lead['preferred_location'])) {
            $q->whereRaw('(location LIKE ? OR city LIKE ?)', ['%' . $lead['preferred_location'] . '%', '%' . $lead['preferred_location'] . '%']);
        }
        if (!empty($lead['budget'])) {
            $q->whereRaw('price <= ?', [(float) $lead['budget'] * 1.1]);
        }
        return $q->orderBy('price')->limit(10)->get();
    }

    public static function primaryImage(int $propertyId): ?string
    {
        $row = PropertyImage::query()->where('property_id', $propertyId)->orderBy('is_primary', 'DESC')->first();
        return $row['file_path'] ?? null;
    }
}
