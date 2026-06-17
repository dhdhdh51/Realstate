<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Setting extends Model
{
    protected static string $table = 'settings';
    protected static array $fillable = ['key_name', 'value', 'group_name', 'type'];

    protected static ?array $cache = null;

    public static function loadAll(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $rows = self::all();
        $out = [];
        foreach ($rows as $row) {
            $out[$row['key_name']] = $row['value'];
        }
        return self::$cache = $out;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::loadAll();
        return $all[$key] ?? $default;
    }

    public static function set(string $key, mixed $value, string $group = 'general', string $type = 'text'): void
    {
        $existing = self::findBy('key_name', $key);
        if ($existing) {
            self::update((int) $existing['id'], ['value' => (string) $value]);
        } else {
            self::create([
                'key_name' => $key,
                'value' => (string) $value,
                'group_name' => $group,
                'type' => $type,
            ]);
        }
        self::$cache = null;
    }

    public static function defaultBranding(): array
    {
        return [
            'company_name' => 'Real Estate Suite',
            'logo' => null,
            'favicon' => null,
            'login_background' => null,
            'primary_color' => '#800000',
            'dark_color' => '#4B0000',
            'light_color' => '#A52A2A',
            'accent_color' => '#C9A227',
            'company_address' => '',
            'company_phone' => '',
            'company_email' => '',
            'gst_number' => '',
            'rera_number' => '',
            'website_url' => '',
            'currency_symbol' => '₹',
            'salary_slip_logo' => null,
            'salary_slip_footer' => 'This is a system generated salary slip and does not require a physical signature.',
            'authorized_signature' => null,
            'email_branding' => '',
            'whatsapp_branding' => '',
        ];
    }

    public static function branding(): array
    {
        $defaults = self::defaultBranding();
        $all = self::loadAll();
        $out = $defaults;
        foreach ($defaults as $key => $val) {
            if (array_key_exists($key, $all) && $all[$key] !== '') {
                $out[$key] = $all[$key];
            }
        }
        return $out;
    }
}
