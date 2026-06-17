<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Shift;
use App\Models\Employee;
use App\Core\Response;

class ShiftController extends Controller
{
    public function index(): void
    {
        $this->view('shifts/index', [
            'pageTitle' => 'Shifts & Office Timing',
            'active' => 'shifts',
            'shifts' => Shift::all('name'),
            'canManage' => can('shifts.manage'),
        ]);
    }

    public function store(): void
    {
        $this->validateCsrf();
        $id = Shift::create($this->shiftData());
        $this->audit('create', 'Shifts', 'Created shift: ' . $this->request->input('name'), ['id' => $id]);
        $this->flashSuccess('Shift created.');
        $this->back();
    }

    public function update(string $id): void
    {
        $this->validateCsrf();
        if (!Shift::find((int) $id)) {
            Response::abort(404, 'Shift not found.');
        }
        Shift::update((int) $id, $this->shiftData());
        $this->audit('update', 'Shifts', 'Updated shift #' . $id);
        $this->flashSuccess('Shift updated.');
        $this->back();
    }

    public function destroy(string $id): void
    {
        $this->validateCsrf();
        if (Employee::query()->where('shift_id', (int) $id)->count() > 0) {
            $this->flashError('This shift is assigned to employees. Reassign them before deleting.');
            $this->back();
        }
        Shift::delete((int) $id);
        $this->flashSuccess('Shift deleted.');
        $this->back();
    }

    private function shiftData(): array
    {
        $weeklyOffs = (array) $this->request->input('weekly_offs', []);
        return [
            'name' => trim((string) $this->request->input('name')),
            'start_time' => $this->request->input('start_time'),
            'end_time' => $this->request->input('end_time'),
            'checkin_grace' => (int) $this->request->input('checkin_grace', 15),
            'checkout_grace' => (int) $this->request->input('checkout_grace', 0),
            'lunch_start' => $this->request->input('lunch_start') ?: null,
            'lunch_end' => $this->request->input('lunch_end') ?: null,
            'weekly_offs' => implode(',', $weeklyOffs),
            'min_full_day_hours' => (float) $this->request->input('min_full_day_hours', 8),
            'min_half_day_hours' => (float) $this->request->input('min_half_day_hours', 4),
            'overtime_eligible' => (int) ($this->request->input('overtime_eligible') ? 1 : 0),
            'field_attendance_allowed' => (int) ($this->request->input('field_attendance_allowed') ? 1 : 0),
            'gps_required' => (int) ($this->request->input('gps_required') ? 1 : 0),
            'office_location' => $this->request->input('office_location'),
            'office_lat' => $this->request->input('office_lat') ?: null,
            'office_lng' => $this->request->input('office_lng') ?: null,
            'geofence_radius' => (int) $this->request->input('geofence_radius', 200),
            'is_active' => 1,
        ];
    }
}
