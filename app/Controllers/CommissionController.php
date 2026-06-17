<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Response;
use App\Models\Commission;
use App\Models\Employee;
use App\Models\Booking;

class CommissionController extends Controller
{
    public function index(): void
    {
        $filters = ['status' => $this->request->input('status')];
        if (!Auth::isBoss() && !can('commission.manage')) {
            $emp = Auth::employee();
            $filters['employee_id'] = $emp ? (int) $emp['id'] : -1;
        }
        $commissions = Commission::withDetails($filters);

        $totals = ['pending' => 0.0, 'approved' => 0.0, 'paid' => 0.0];
        foreach ($commissions as $c) {
            $totals[strtolower($c['status'])] = ($totals[strtolower($c['status'])] ?? 0) + (float) $c['amount'];
        }

        $this->view('commissions/index', [
            'pageTitle' => 'Commissions',
            'active' => 'commissions',
            'commissions' => $commissions,
            'employees' => Employee::all('full_name'),
            'bookings' => Booking::all('booking_code'),
            'totals' => $totals,
            'canManage' => can('commission.manage'),
        ]);
    }

    public function store(): void
    {
        $this->validateCsrf();
        $this->authorize('commission.manage');
        Commission::create([
            'employee_id' => (int) $this->request->input('employee_id'),
            'booking_id' => $this->request->input('booking_id') ?: null,
            'type' => $this->request->input('type', 'Agent'),
            'amount' => (float) $this->request->input('amount', 0),
            'status' => 'Pending',
            'notes' => $this->request->input('notes'),
        ]);
        $this->audit('create', 'Commission', 'Created commission entry');
        $this->flashSuccess('Commission added.');
        $this->back();
    }

    public function updateStatus(string $id): void
    {
        $this->validateCsrf();
        $this->authorize('commission.manage');
        $commission = Commission::find((int) $id);
        if (!$commission) {
            Response::abort(404, 'Commission not found.');
        }
        $status = $this->request->input('status', $commission['status']);
        Commission::update((int) $id, [
            'status' => $status,
            'approved_by' => Auth::id(),
        ]);
        $this->audit('update', 'Commission', "Commission #$id -> $status");
        $this->flashSuccess('Commission status updated to ' . $status . '.');
        $this->back();
    }
}
