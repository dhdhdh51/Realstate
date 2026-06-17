<?php

declare(strict_types=1);

namespace App\Core;

class Response
{
    public static function redirect(string $to): never
    {
        header('Location: ' . url($to));
        exit;
    }

    public static function back(): never
    {
        $ref = $_SERVER['HTTP_REFERER'] ?? '/';
        header('Location: ' . $ref);
        exit;
    }

    public static function json(mixed $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    public static function abort(int $status, string $message = ''): never
    {
        http_response_code($status);
        $titles = [
            403 => 'Access Denied',
            404 => 'Page Not Found',
            500 => 'Server Error',
        ];
        $title = $titles[$status] ?? 'Error';
        $message = $message ?: $title;
        if (is_file(APP_PATH . '/Views/errors/' . $status . '.php')) {
            View::render('errors/' . $status, compact('message', 'title'), 'auth');
        } else {
            echo "<h1>$status - $title</h1><p>$message</p>";
        }
        exit;
    }
}
