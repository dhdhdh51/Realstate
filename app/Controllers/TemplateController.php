<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Response;
use App\Models\MessageTemplate;

class TemplateController extends Controller
{
    public function index(): void
    {
        $this->view('templates/index', [
            'pageTitle' => 'Message Templates',
            'active' => 'templates',
            'templates' => MessageTemplate::all('channel'),
            'canManage' => can('templates.manage'),
        ]);
    }

    public function store(): void
    {
        $this->validateCsrf();
        $this->authorize('templates.manage');
        MessageTemplate::create([
            'name' => $this->request->input('name'),
            'channel' => $this->request->input('channel', 'whatsapp'),
            'subject' => $this->request->input('subject'),
            'body' => $this->request->input('body'),
            'category' => $this->request->input('category'),
            'is_active' => 1,
        ]);
        $this->flashSuccess('Template created.');
        $this->back();
    }

    public function update(string $id): void
    {
        $this->validateCsrf();
        $this->authorize('templates.manage');
        if (!MessageTemplate::find((int) $id)) {
            Response::abort(404, 'Template not found.');
        }
        MessageTemplate::update((int) $id, [
            'name' => $this->request->input('name'),
            'channel' => $this->request->input('channel'),
            'subject' => $this->request->input('subject'),
            'body' => $this->request->input('body'),
            'category' => $this->request->input('category'),
            'is_active' => (int) $this->request->input('is_active', 1),
        ]);
        $this->flashSuccess('Template updated.');
        $this->back();
    }

    public function destroy(string $id): void
    {
        $this->validateCsrf();
        $this->authorize('templates.manage');
        MessageTemplate::delete((int) $id);
        $this->flashSuccess('Template deleted.');
        $this->back();
    }
}
