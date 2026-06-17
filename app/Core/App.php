<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\Setting;

class App
{
    protected Router $router;

    public function __construct()
    {
        Session::start();
        $this->router = new Router();
    }

    public function boot(): void
    {
        // Share branding/settings with all views
        try {
            View::share('brand', Setting::branding());
            View::share('authUser', Auth::user());
            View::share('authPermissions', Auth::check() ? Auth::permissions() : []);
            View::share('isBoss', Auth::isBoss());
        } catch (\Throwable $e) {
            // DB not yet installed — only the installer/landing should work
            View::share('brand', Setting::defaultBranding());
            View::share('dbError', $e->getMessage());
        }

        // Load route definitions
        $registerRoutes = require CONFIG_PATH . '/routes.php';
        $registerRoutes($this->router);
    }

    public function run(): void
    {
        $request = new Request();

        try {
            $this->router->dispatch($request);
        } catch (\Throwable $e) {
            $this->handleException($e);
        }
    }

    protected function handleException(\Throwable $e): void
    {
        $debug = filter_var(Env::get('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN);

        // Log
        @file_put_contents(
            STORAGE_PATH . '/logs/error-' . date('Y-m-d') . '.log',
            '[' . now() . '] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine() . "\n" . $e->getTraceAsString() . "\n\n",
            FILE_APPEND
        );

        if ($debug) {
            http_response_code(500);
            echo '<h1>Application Error</h1>';
            echo '<p><strong>' . e($e->getMessage()) . '</strong></p>';
            echo '<pre>' . e($e->getFile() . ':' . $e->getLine()) . "\n\n" . e($e->getTraceAsString()) . '</pre>';
            exit;
        }

        Response::abort(500, 'Something went wrong. Please try again later.');
    }
}
