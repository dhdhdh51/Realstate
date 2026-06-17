<?php

declare(strict_types=1);

namespace App\Core;

class View
{
    protected static array $shared = [];

    public static function share(string $key, mixed $value): void
    {
        self::$shared[$key] = $value;
    }

    public static function render(string $view, array $data = [], ?string $layout = 'app'): void
    {
        echo self::capture($view, $data, $layout);
    }

    public static function capture(string $view, array $data = [], ?string $layout = 'app'): string
    {
        $data = array_merge(self::$shared, $data);
        $viewFile = APP_PATH . '/Views/' . str_replace('.', '/', $view) . '.php';

        if (!is_file($viewFile)) {
            throw new \RuntimeException("View not found: $view ($viewFile)");
        }

        extract($data, EXTR_SKIP);
        ob_start();
        include $viewFile;
        $content = ob_get_clean();

        if ($layout === null) {
            return $content;
        }

        $layoutFile = APP_PATH . '/Views/layouts/' . $layout . '.php';
        if (!is_file($layoutFile)) {
            return $content;
        }

        extract($data, EXTR_SKIP);
        ob_start();
        include $layoutFile;
        return ob_get_clean();
    }

    /** Render a partial inline (returns string). */
    public static function partial(string $view, array $data = []): string
    {
        return self::capture($view, $data, null);
    }
}
