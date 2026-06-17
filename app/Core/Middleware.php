<?php

declare(strict_types=1);

namespace App\Core;

class Middleware
{
    /**
     * Run a named middleware. Supports "name" or "name:arg".
     */
    public static function run(string $middleware, Request $request): void
    {
        [$name, $arg] = array_pad(explode(':', $middleware, 2), 2, null);

        switch ($name) {
            case 'auth':
                if (!Auth::check()) {
                    Session::flash('error', 'Please sign in to continue.');
                    Response::redirect('/login');
                }
                break;

            case 'guest':
                if (Auth::check()) {
                    Response::redirect('/dashboard');
                }
                break;

            case 'permission':
                if ($arg !== null && !Auth::can($arg)) {
                    Response::abort(403, 'You do not have permission to access this section.');
                }
                break;

            case 'role':
                if ($arg !== null) {
                    $roles = explode('|', $arg);
                    if (!in_array(Auth::roleSlug(), $roles, true) && !Auth::isBoss()) {
                        Response::abort(403, 'This area is restricted.');
                    }
                }
                break;

            case 'active':
                $user = Auth::user();
                if ($user && (int) $user['is_active'] !== 1) {
                    Auth::logout();
                    Session::flash('error', 'Your account has been deactivated.');
                    Response::redirect('/login');
                }
                break;
        }
    }
}
