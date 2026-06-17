<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Response;
use App\Models\SiteVisit;
use App\Models\Lead;
use App\Models\Property;
use App\Models\Employee;
use App\Models\LeadActivity;

class SiteVisitController extends Controller
{
    private function scope(): array
    {
        $filters = ['status' => $this->request->input('status')];
        $role = Auth::roleSlug();
        if (!Auth::isBoss() && $role === 'sales_agent') {
            $emp = Auth::employee();
            $filters['agent_id'] = $emp ? (int) $emp['id'] : -1;
        }
        return $filters;
    }

    public function index(): void
    {
        $this->view('sitevisits/index', [
            'pageTitle' => 'Site Visits',
            'active' => 'sitevisits',
            'visits' => SiteVisit::withDetails($this->scope()),
            'statuses' => ['Scheduled', 'Completed', 'Cancelled', 'Rescheduled', 'Booking Done'],
        ]);
    }

    public function create(): void
    {
        $this->view('sitevisits/form', [
            'pageTitle' => 'Schedule Site Visit',
            'active' => 'sitevisits',
            'leads' => Lead::all('name'),
            'properties' => Property::all('project_name'),
            'agents' => Employee::all('full_name'),
        ]);
    }

    public function store(): void
    {
        $this->validateCsrf();
        $id = SiteVisit::create([
            'visit_code' => SiteVisit::nextCode(),
            'lead_id' => $this->request->input('lead_id') ?: null,
            'property_id' => $this->request->input('property_id') ?: null,
            'agent_id' => $this->request->input('agent_id') ?: null,
            'scheduled_at' => $this->request->input('scheduled_at'),
            'status' => 'Scheduled',
            'notes' => $this->request->input('notes'),
            'created_by' => Auth::id(),
        ]);
        if ($this->request->input('lead_id')) {
            LeadActivity::add((int) $this->request->input('lead_id'), 'note', 'Site visit scheduled for ' . fmt_datetime($this->request->input('scheduled_at')));
            Lead::update((int) $this->request->input('lead_id'), ['status' => 'Site Visit Scheduled']);
        }
        $this->audit('create', 'Site Visits', "Scheduled site visit #$id");
        $this->flashSuccess('Site visit scheduled.');
        $this->redirect('/site-visits');
    }

    public function update(string $id): void
    {
        $this->validateCsrf();
        $visit = SiteVisit::find((int) $id);
        if (!$visit) {
            Response::abort(404, 'Site visit not found.');
        }
        SiteVisit::update((int) $id, [
            'status' => $this->request->input('status', $visit['status']),
            'feedback' => $this->request->input('feedback'),
            'notes' => $this->request->input('notes', $visit['notes']),
            'scheduled_at' => $this->request->input('scheduled_at') ?: $visit['scheduled_at'],
        ]);
        if (in_array($this->request->input('status'), ['Completed', 'Booking Done'], true) && $visit['lead_id']) {
            Lead::update((int) $visit['lead_id'], ['status' => $this->request->input('status') === 'Booking Done' ? 'Booking' : 'Site Visit Completed']);
            LeadActivity::add((int) $visit['lead_id'], 'note', 'Site visit ' . $this->request->input('status'));
        }
        $this->audit('update', 'Site Visits', "Updated site visit #$id");
        $this->flashSuccess('Site visit updated.');
        $this->back();
    }

    public function checkin(string $id): void
    {
        $this->validateCsrf();
        $visit = SiteVisit::find((int) $id);
        if (!$visit) {
            Response::abort(404, 'Site visit not found.');
        }
        SiteVisit::update((int) $id, [
            'checked_in_at' => now(),
            'check_in_lat' => $this->request->input('lat') ?: null,
            'check_in_lng' => $this->request->input('lng') ?: null,
        ]);
        $this->flashSuccess('Checked in at the site location.');
        $this->back();
    }
}
