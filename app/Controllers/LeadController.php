<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Response;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Employee;
use App\Models\Property;
use App\Models\MessageTemplate;

class LeadController extends Controller
{
    /** Scope filters so agents see only their leads and managers only their department. */
    private function scopeFilters(): array
    {
        $filters = [
            'status' => $this->request->input('status'),
            'source' => $this->request->input('source'),
        ];
        $role = Auth::roleSlug();
        if (Auth::isBoss() || in_array($role, ['admin', 'hr'], true)) {
            return $filters;
        }
        if ($role === 'manager') {
            $filters['department_id'] = Auth::departmentId();
            return $filters;
        }
        // sales agent / employee: only own leads
        $emp = Auth::employee();
        $filters['assigned_to'] = $emp ? (int) $emp['id'] : -1;
        return $filters;
    }

    public function index(): void
    {
        $filters = $this->scopeFilters();
        $leads = Lead::withAgent($filters);

        $this->view('leads/index', [
            'pageTitle' => 'Leads',
            'active' => 'leads',
            'leads' => $leads,
            'pipeline' => Lead::pipelineCounts(isset($filters['assigned_to']) ? ['assigned_to' => $filters['assigned_to']] : []),
            'sources' => Lead::SOURCES,
            'stages' => Lead::PIPELINE,
            'filters' => $filters,
        ]);
    }

    public function create(): void
    {
        $this->view('leads/form', [
            'pageTitle' => 'New Lead',
            'active' => 'leads',
            'lead' => null,
            'agents' => $this->assignableAgents(),
            'sources' => Lead::SOURCES,
        ]);
    }

    public function store(): void
    {
        $this->validateCsrf();
        $mobile = trim((string) $this->request->input('mobile'));
        $email = trim((string) $this->request->input('email'));

        if ($mobile && Lead::findDuplicate($mobile, $email ?: null)) {
            $this->flashError('A lead with this mobile or email already exists (duplicate detected).');
            $this->back();
        }

        $assignedTo = $this->request->input('assigned_to') ?: null;
        // Agents auto-assign to themselves
        if (!Auth::isBoss() && Auth::roleSlug() === 'sales_agent') {
            $emp = Auth::employee();
            $assignedTo = $emp ? (int) $emp['id'] : null;
        }

        $id = Lead::create([
            'lead_code' => Lead::nextCode(),
            'name' => $this->request->input('name'),
            'mobile' => $mobile,
            'email' => $email,
            'budget' => $this->request->input('budget') ?: null,
            'preferred_location' => $this->request->input('preferred_location'),
            'property_type' => $this->request->input('property_type'),
            'source' => $this->request->input('source', 'Manual'),
            'assigned_to' => $assignedTo,
            'status' => 'New',
            'next_followup_date' => $this->request->input('next_followup_date') ?: null,
            'notes' => $this->request->input('notes'),
            'created_by' => Auth::id(),
        ]);
        LeadActivity::add($id, 'note', 'Lead created.');
        $this->audit('create', 'CRM', "Created lead: " . $this->request->input('name'), ['id' => $id]);
        $this->flashSuccess('Lead created.');
        $this->redirect('/leads/' . $id);
    }

    public function show(string $id): void
    {
        $lead = Lead::detail((int) $id);
        if (!$lead) {
            Response::abort(404, 'Lead not found.');
        }
        $this->guardOwnership($lead);

        $this->view('leads/show', [
            'pageTitle' => $lead['name'],
            'active' => 'leads',
            'lead' => $lead,
            'timeline' => LeadActivity::timeline((int) $id),
            'matches' => Property::matchForLead($lead),
            'stages' => Lead::PIPELINE,
            'agents' => $this->assignableAgents(),
            'templates' => MessageTemplate::byChannel('whatsapp'),
            'canAssign' => can('leads.assign'),
        ]);
    }

    public function edit(string $id): void
    {
        $lead = Lead::find((int) $id);
        if (!$lead) {
            Response::abort(404, 'Lead not found.');
        }
        $this->guardOwnership($lead);
        $this->view('leads/form', [
            'pageTitle' => 'Edit ' . $lead['name'],
            'active' => 'leads',
            'lead' => $lead,
            'agents' => $this->assignableAgents(),
            'sources' => Lead::SOURCES,
        ]);
    }

    public function update(string $id): void
    {
        $this->validateCsrf();
        $lead = Lead::find((int) $id);
        if (!$lead) {
            Response::abort(404, 'Lead not found.');
        }
        $this->guardOwnership($lead);

        Lead::update((int) $id, [
            'name' => $this->request->input('name'),
            'mobile' => $this->request->input('mobile'),
            'email' => $this->request->input('email'),
            'budget' => $this->request->input('budget') ?: null,
            'preferred_location' => $this->request->input('preferred_location'),
            'property_type' => $this->request->input('property_type'),
            'source' => $this->request->input('source'),
            'next_followup_date' => $this->request->input('next_followup_date') ?: null,
            'notes' => $this->request->input('notes'),
        ]);
        $this->audit('update', 'CRM', "Updated lead #$id");
        $this->flashSuccess('Lead updated.');
        $this->redirect('/leads/' . $id);
    }

    public function addActivity(string $id): void
    {
        $this->validateCsrf();
        $lead = Lead::find((int) $id);
        if (!$lead) {
            Response::abort(404, 'Lead not found.');
        }
        $this->guardOwnership($lead);
        $type = $this->request->input('type', 'note');
        LeadActivity::add((int) $id, $type, $this->request->input('description'), [
            'scheduled_at' => $this->request->input('scheduled_at') ?: null,
        ]);
        if ($this->request->input('next_followup_date')) {
            Lead::update((int) $id, ['next_followup_date' => $this->request->input('next_followup_date')]);
        }
        $this->flashSuccess('Activity logged.');
        $this->back();
    }

    public function changeStatus(string $id): void
    {
        $this->validateCsrf();
        $lead = Lead::find((int) $id);
        if (!$lead) {
            Response::abort(404, 'Lead not found.');
        }
        $this->guardOwnership($lead);
        $new = $this->request->input('status');
        Lead::update((int) $id, ['status' => $new]);
        LeadActivity::add((int) $id, 'status_change', "Status changed to $new", ['old_status' => $lead['status'], 'new_status' => $new]);
        $this->audit('status', 'CRM', "Lead #$id status -> $new");
        $this->flashSuccess('Lead status updated to ' . $new . '.');
        $this->back();
    }

    public function assign(string $id): void
    {
        $this->validateCsrf();
        $lead = Lead::find((int) $id);
        if (!$lead) {
            Response::abort(404, 'Lead not found.');
        }
        $agentId = (int) $this->request->input('assigned_to');
        Lead::update((int) $id, ['assigned_to' => $agentId]);
        $agent = Employee::find($agentId);
        LeadActivity::add((int) $id, 'assignment', 'Lead assigned to ' . ($agent['full_name'] ?? 'agent'));
        $this->audit('assign', 'CRM', "Lead #$id assigned to employee #$agentId");
        $this->flashSuccess('Lead reassigned.');
        $this->back();
    }

    public function destroy(string $id): void
    {
        $this->validateCsrf();
        Lead::delete((int) $id);
        $this->audit('delete', 'CRM', "Deleted lead #$id");
        $this->flashSuccess('Lead deleted.');
        $this->redirect('/leads');
    }

    private function assignableAgents(): array
    {
        if (Auth::roleSlug() === 'manager' && !Auth::isBoss()) {
            return Employee::inDepartment((int) Auth::departmentId());
        }
        return Employee::all('full_name');
    }

    private function guardOwnership(array $lead): void
    {
        if (Auth::isBoss()) {
            return;
        }
        $role = Auth::roleSlug();
        if (in_array($role, ['admin', 'hr'], true)) {
            return;
        }
        $emp = Auth::employee();
        if ($role === 'sales_agent') {
            if (!$emp || (int) $lead['assigned_to'] !== (int) $emp['id']) {
                Response::abort(403, 'You can only access leads assigned to you.');
            }
        } elseif ($role === 'manager') {
            $assignedEmp = $lead['assigned_to'] ? Employee::find((int) $lead['assigned_to']) : null;
            if ($assignedEmp && (int) $assignedEmp['department_id'] !== (int) Auth::departmentId()) {
                Response::abort(403, 'This lead belongs to another department.');
            }
        }
    }
}
