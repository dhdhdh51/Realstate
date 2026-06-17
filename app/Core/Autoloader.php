<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Minimal PSR-4 autoloader so the application runs on any host
 * without requiring "composer install" (useful on locked-down shared hosting).
 */
class Autoloader
{
    /** @var array<string,string> */
    protected static array $prefixes = [];

    /**
     * @param array<string,string> $prefixes  Map of namespace prefix => base directory
     */
    public static function register(array $prefixes): void
    {
        foreach ($prefixes as $prefix => $baseDir) {
            self::$prefixes[trim($prefix, '\\') . '\\'] = rtrim($baseDir, '/\\') . '/';
        }

        spl_autoload_register([self::class, 'load']);
    }

    public static function load(string $class): void
    {
        foreach (self::$prefixes as $prefix => $baseDir) {
            if (str_starts_with($class, $prefix)) {
                $relative = substr($class, strlen($prefix));
                $file = $baseDir . str_replace('\\', '/', $relative) . '.php';
                if (is_file($file)) {
                    require $file;
                    return;
                }
            }
        }
    }
}
