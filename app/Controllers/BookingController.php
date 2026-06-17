<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Response;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Lead;
use App\Models\Property;
use App\Models\Employee;
use App\Models\Commission;

class BookingController extends Controller
{
    private function scope(): array
    {
        $filters = ['status' => $this->request->input('status')];
        if (!Auth::isBoss() && Auth::roleSlug() === 'sales_agent') {
            $emp = Auth::employee();
            $filters['agent_id'] = $emp ? (int) $emp['id'] : -1;
        }
        return $filters;
    }

    public function index(): void
    {
        $this->view('bookings/index', [
            'pageTitle' => 'Bookings',
            'active' => 'bookings',
            'bookings' => Booking::withDetails($this->scope()),
            'statuses' => ['Pending', 'Confirmed', 'Cancelled', 'Completed'],
        ]);
    }

    public function create(): void
    {
        $this->view('bookings/form', [
            'pageTitle' => 'New Booking',
            'active' => 'bookings',
            'leads' => Lead::all('name'),
            'properties' => Property::query()->whereRaw("status IN ('Available','Hold')")->orderBy('project_name')->get(),
            'agents' => Employee::all('full_name'),
        ]);
    }

    public function store(): void
    {
        $this->validateCsrf();
        $propertyId = $this->request->input('property_id') ?: null;
        $id = Booking::create([
            'booking_code' => Booking::nextCode(),
            'lead_id' => $this->request->input('lead_id') ?: null,
            'property_id' => $propertyId,
            'customer_name' => $this->request->input('customer_name'),
            'customer_mobile' => $this->request->input('customer_mobile'),
            'agent_id' => $this->request->input('agent_id') ?: null,
            'total_amount' => (float) $this->request->input('total_amount', 0),
            'booking_amount' => (float) $this->request->input('booking_amount', 0),
            'payment_schedule' => $this->request->input('payment_schedule'),
            'status' => 'Confirmed',
            'booking_date' => $this->request->input('booking_date', today()),
            'created_by' => Auth::id(),
        ]);

        // Mark property as booked and lead as Won
        if ($propertyId) {
            Property::update((int) $propertyId, ['status' => 'Booked']);
        }
        if ($this->request->input('lead_id')) {
            Lead::update((int) $this->request->input('lead_id'), ['status' => 'Won']);
        }

        // Auto-create a pending agent commission (1% of booking value, configurable later)
        if ($this->request->input('agent_id')) {
            $rate = 0.01;
            Commission::create([
                'employee_id' => (int) $this->request->input('agent_id'),
                'booking_id' => $id,
                'type' => 'Booking',
                'amount' => round((float) $this->request->input('total_amount', 0) * $rate, 2),
                'status' => 'Pending',
                'notes' => 'Auto-generated booking commission (1%).',
            ]);
        }

        $this->audit('create', 'Bookings', "Created booking #$id");
        $this->flashSuccess('Booking created and property marked as Booked.');
        $this->redirect('/bookings/' . $id);
    }

    public function show(string $id): void
    {
        $booking = Booking::detail((int) $id);
        if (!$booking) {
            Response::abort(404, 'Booking not found.');
        }
        $collected = Payment::collectedForBooking((int) $id);
        $this->view('bookings/show', [
            'pageTitle' => 'Booking ' . $booking['booking_code'],
            'active' => 'bookings',
            'booking' => $booking,
            'payments' => Payment::forBooking((int) $id),
            'collected' => $collected,
            'pending' => max(0, (float) $booking['total_amount'] - $collected),
        ]);
    }

    public function update(string $id): void
    {
        $this->validateCsrf();
        $booking = Booking::find((int) $id);
        if (!$booking) {
            Response::abort(404, 'Booking not found.');
        }
        Booking::update((int) $id, [
            'status' => $this->request->input('status', $booking['status']),
            'agreement_status' => $this->request->input('agreement_status', $booking['agreement_status']),
            'payment_schedule' => $this->request->input('payment_schedule', $booking['payment_schedule']),
        ]);
        $this->audit('update', 'Bookings', "Updated booking #$id");
        $this->flashSuccess('Booking updated.');
        $this->back();
    }

    public function addPayment(string $id): void
    {
        $this->validateCsrf();
        $booking = Booking::find((int) $id);
        if (!$booking) {
            Response::abort(404, 'Booking not found.');
        }
        Payment::create([
            'booking_id' => (int) $id,
            'amount' => (float) $this->request->input('amount', 0),
            'payment_date' => $this->request->input('payment_date', today()),
            'mode' => $this->request->input('mode', 'Bank Transfer'),
            'reference' => $this->request->input('reference'),
            'notes' => $this->request->input('notes'),
            'created_by' => Auth::id(),
        ]);
        $this->audit('payment', 'Bookings', "Recorded payment for booking #$id");
        $this->flashSuccess('Payment recorded.');
        $this->back();
    }
}
