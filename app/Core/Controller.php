<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\AuditLog;

abstract class Controller
{
    protected Request $request;

    public function setRequest(Request $request): void
    {
        $this->request = $request;
    }

    protected function view(string $view, array $data = [], ?string $layout = 'app'): void
    {
        View::render($view, $data, $layout);
    }

    protected function redirect(string $to): never
    {
        Response::redirect($to);
    }

    protected function back(): never
    {
        Response::back();
    }

    protected function json(mixed $data, int $status = 200): never
    {
        Response::json($data, $status);
    }

    protected function validateCsrf(): void
    {
        if (!Session::verifyCsrf($this->request->input('_token'))) {
            Response::abort(419, 'Your session expired. Please try again.');
        }
    }

    /**
     * Enforce a permission, abort 403 if missing.
     */
    protected function authorize(string $permission): void
    {
        if (!Auth::can($permission)) {
            Response::abort(403, 'You do not have permission to perform this action.');
        }
    }

    protected function flashSuccess(string $message): void
    {
        Session::flash('success', $message);
    }

    protected function flashError(string $message): void
    {
        Session::flash('error', $message);
    }

    protected function audit(string $action, string $module, ?string $description = null, array $meta = []): void
    {
        AuditLog::log($action, $module, $description, $meta);
    }
}
