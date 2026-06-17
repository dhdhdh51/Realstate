<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\AuditLog;

class AuditController extends Controller
{
    public function index(): void
    {
        $this->view('audit/index', [
            'pageTitle' => 'Audit Logs',
            'active' => 'audit',
            'logs' => AuditLog::recent(200),
        ]);
    }
}
