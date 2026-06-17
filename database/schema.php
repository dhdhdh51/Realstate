<?php

declare(strict_types=1);

use App\Core\Schema\Blueprint;

/**
 * Single source of truth for the database schema.
 * Returns an ordered list of Blueprint definitions. The Migrator compiles
 * these to MySQL or SQLite DDL depending on the configured driver.
 */

return function (): array {
    $tables = [];

    // ---------------------------------------------------------------
    // RBAC + Core
    // ---------------------------------------------------------------
    $tables[] = (new Blueprint('roles'))
        ->id()
        ->string('name', 100)
        ->string('slug', 100)
        ->text('description')
        ->boolean('is_system', false)
        ->timestamps()
        ->unique('slug');

    $tables[] = (new Blueprint('permissions'))
        ->id()
        ->string('name', 150)
        ->string('slug', 150)
        ->string('module', 80)
        ->text('description')
        ->timestamps()
        ->unique('slug');

    $tables[] = (new Blueprint('role_permissions'))
        ->id()
        ->foreignId('role_id', false)
        ->foreignId('permission_id', false)
        ->timestamps()
        ->index('role_id')
        ->foreign('role_id', 'roles', 'id', 'CASCADE')
        ->foreign('permission_id', 'permissions', 'id', 'CASCADE');

    $tables[] = (new Blueprint('users'))
        ->id()
        ->string('name', 150)
        ->string('email', 191)
        ->string('password', 255)
        ->foreignId('role_id', false)
        ->string('phone', 30, true)
        ->string('avatar', 255, true)
        ->boolean('is_active', true)
        ->datetime('last_login_at')
        ->timestamps()
        ->unique('email')
        ->foreign('role_id', 'roles', 'id', 'RESTRICT');

    $tables[] = (new Blueprint('user_permissions'))
        ->id()
        ->foreignId('user_id', false)
        ->foreignId('permission_id', false)
        ->boolean('granted', true)
        ->timestamps()
        ->index('user_id')
        ->foreign('user_id', 'users', 'id', 'CASCADE')
        ->foreign('permission_id', 'permissions', 'id', 'CASCADE');

    $tables[] = (new Blueprint('settings'))
        ->id()
        ->string('key_name', 150)
        ->text('value')
        ->string('group_name', 80, true, 'general')
        ->string('type', 40, false, 'text')
        ->timestamps()
        ->unique('key_name');

    $tables[] = (new Blueprint('audit_logs'))
        ->id()
        ->foreignId('user_id', true)
        ->string('action', 80)
        ->string('module', 80)
        ->text('description')
        ->text('meta')
        ->string('ip', 64, true)
        ->string('user_agent', 255, true)
        ->datetime('created_at')
        ->index('module')
        ->index('user_id');

    // ---------------------------------------------------------------
    // HRMS - Departments / Employees / Documents
    // ---------------------------------------------------------------
    $tables[] = (new Blueprint('departments'))
        ->id()
        ->string('name', 150)
        ->string('code', 40, true)
        ->text('description')
        ->foreignId('manager_id', true)   // references employees.id
        ->boolean('is_active', true)
        ->timestamps()
        ->index('name');

    $tables[] = (new Blueprint('shifts'))
        ->id()
        ->string('name', 100)
        ->time('start_time', false)
        ->time('end_time', false)
        ->integer('checkin_grace', false, 15)     // minutes
        ->integer('checkout_grace', false, 0)
        ->time('lunch_start')
        ->time('lunch_end')
        ->string('weekly_offs', 60, true, 'Sunday') // CSV of weekday names
        ->decimal('min_full_day_hours', 5, 2, false, '8.00')
        ->decimal('min_half_day_hours', 5, 2, false, '4.00')
        ->boolean('overtime_eligible', false)
        ->boolean('field_attendance_allowed', false)
        ->boolean('gps_required', false)
        ->string('office_location', 191, true)
        ->decimal('office_lat', 10, 7, true, null)
        ->decimal('office_lng', 10, 7, true, null)
        ->integer('geofence_radius', false, 200) // meters
        ->boolean('is_active', true)
        ->timestamps();

    $tables[] = (new Blueprint('employees'))
        ->id()
        ->foreignId('user_id', true)
        ->string('employee_code', 50)
        ->string('full_name', 191)
        ->string('photo', 255, true)
        ->string('mobile', 30, true)
        ->string('email', 191, true)
        ->text('address')
        ->date('dob')
        ->enum('gender', ['Male', 'Female', 'Other'], true)
        ->date('joining_date')
        ->foreignId('department_id', true)
        ->string('designation', 120, true)
        ->foreignId('manager_id', true) // employees.id
        ->foreignId('shift_id', true)
        ->string('branch', 120, true)
        ->enum('employment_status', ['Active', 'Probation', 'Notice Period', 'Resigned', 'Terminated'], false, 'Active')
        ->date('exit_date')
        ->string('pan', 20, true)
        ->string('aadhaar', 20, true)
        ->string('bank_account_name', 150, true)
        ->string('bank_account_number', 50, true)
        ->string('bank_ifsc', 20, true)
        ->string('bank_name', 120, true)
        ->string('emergency_contact_name', 120, true)
        ->string('emergency_contact_phone', 30, true)
        ->timestamps()
        ->unique('employee_code')
        ->index('department_id')
        ->foreign('user_id', 'users', 'id', 'SET NULL')
        ->foreign('department_id', 'departments', 'id', 'SET NULL')
        ->foreign('shift_id', 'shifts', 'id', 'SET NULL');

    $tables[] = (new Blueprint('employee_documents'))
        ->id()
        ->foreignId('employee_id', false)
        ->string('doc_type', 80)
        ->string('file_path', 255)
        ->string('original_name', 191, true)
        ->foreignId('uploaded_by', true)
        ->timestamps()
        ->index('employee_id')
        ->foreign('employee_id', 'employees', 'id', 'CASCADE');

    // Face enrollment + verification logs
    $tables[] = (new Blueprint('face_templates'))
        ->id()
        ->foreignId('employee_id', false)
        ->text('template')         // encrypted descriptor / hash
        ->string('image_path', 255, true)
        ->foreignId('enrolled_by', true)
        ->boolean('is_active', true)
        ->timestamps()
        ->index('employee_id')
        ->foreign('employee_id', 'employees', 'id', 'CASCADE');

    $tables[] = (new Blueprint('face_logs'))
        ->id()
        ->foreignId('employee_id', true)
        ->enum('action', ['enroll', 're-enroll', 'reset', 'verify'], false)
        ->enum('result', ['success', 'failed'], false, 'success')
        ->decimal('confidence', 5, 2, true, null)
        ->foreignId('performed_by', true)
        ->string('ip', 64, true)
        ->datetime('created_at')
        ->index('employee_id');

    // ---------------------------------------------------------------
    // Attendance
    // ---------------------------------------------------------------
    $tables[] = (new Blueprint('attendances'))
        ->id()
        ->foreignId('employee_id', false)
        ->date('work_date', false)
        ->datetime('check_in')
        ->datetime('check_out')
        ->enum('status', ['Present', 'Late', 'Half Day', 'Absent', 'Leave', 'Weekly Off', 'Holiday', 'Early Checkout', 'Overtime', 'Field Attendance', 'Pending Approval'], false, 'Absent')
        ->decimal('working_hours', 6, 2, false, '0.00')
        ->integer('late_minutes', false, 0)
        ->integer('early_minutes', false, 0)
        ->decimal('overtime_hours', 6, 2, false, '0.00')
        ->enum('method', ['Office', 'Face', 'GPS', 'Geofence', 'Field', 'Manual'], false, 'Office')
        ->decimal('check_in_lat', 10, 7, true, null)
        ->decimal('check_in_lng', 10, 7, true, null)
        ->decimal('check_out_lat', 10, 7, true, null)
        ->decimal('check_out_lng', 10, 7, true, null)
        ->boolean('is_field', false)
        ->boolean('face_verified', false)
        ->string('photo', 255, true)
        ->text('reason')
        ->string('ip', 64, true)
        ->string('device', 191, true)
        ->foreignId('approved_by', true)
        ->timestamps()
        ->unique('employee_id', 'work_date')
        ->index('work_date')
        ->foreign('employee_id', 'employees', 'id', 'CASCADE');

    $tables[] = (new Blueprint('attendance_corrections'))
        ->id()
        ->foreignId('attendance_id', true)
        ->foreignId('employee_id', false)
        ->date('work_date', false)
        ->foreignId('requested_by', true)
        ->string('requested_status', 40, true)
        ->datetime('requested_check_in')
        ->datetime('requested_check_out')
        ->text('reason')
        ->enum('status', ['Pending', 'Approved', 'Rejected'], false, 'Pending')
        ->foreignId('approved_by', true)
        ->text('approver_remarks')
        ->timestamps()
        ->index('employee_id')
        ->foreign('employee_id', 'employees', 'id', 'CASCADE');

    $tables[] = (new Blueprint('holidays'))
        ->id()
        ->string('title', 150)
        ->date('holiday_date', false)
        ->enum('type', ['Public', 'Optional', 'Company'], false, 'Public')
        ->boolean('is_active', true)
        ->timestamps()
        ->index('holiday_date');

    // ---------------------------------------------------------------
    // Leave
    // ---------------------------------------------------------------
    $tables[] = (new Blueprint('leave_types'))
        ->id()
        ->string('name', 100)
        ->string('code', 20, true)
        ->boolean('is_paid', true)
        ->decimal('annual_quota', 6, 1, false, '12.0')
        ->boolean('is_active', true)
        ->timestamps();

    $tables[] = (new Blueprint('leave_balances'))
        ->id()
        ->foreignId('employee_id', false)
        ->foreignId('leave_type_id', false)
        ->integer('year', false)
        ->decimal('allocated', 6, 1, false, '0.0')
        ->decimal('used', 6, 1, false, '0.0')
        ->timestamps()
        ->index('employee_id')
        ->foreign('employee_id', 'employees', 'id', 'CASCADE')
        ->foreign('leave_type_id', 'leave_types', 'id', 'CASCADE');

    $tables[] = (new Blueprint('leaves'))
        ->id()
        ->foreignId('employee_id', false)
        ->foreignId('leave_type_id', false)
        ->date('from_date', false)
        ->date('to_date', false)
        ->decimal('days', 5, 1, false, '1.0')
        ->text('reason')
        ->enum('status', ['Pending', 'Manager Approved', 'Approved', 'Rejected', 'Cancelled'], false, 'Pending')
        ->foreignId('manager_approved_by', true)
        ->foreignId('hr_approved_by', true)
        ->text('approver_remarks')
        ->datetime('applied_at')
        ->timestamps()
        ->index('employee_id')
        ->foreign('employee_id', 'employees', 'id', 'CASCADE')
        ->foreign('leave_type_id', 'leave_types', 'id', 'CASCADE');

    // ---------------------------------------------------------------
    // CRM - Leads / Properties / Site Visits / Bookings
    // ---------------------------------------------------------------
    $tables[] = (new Blueprint('leads'))
        ->id()
        ->string('lead_code', 40)
        ->string('name', 150)
        ->string('mobile', 30, true)
        ->string('email', 150, true)
        ->decimal('budget', 14, 2, true, null)
        ->string('preferred_location', 150, true)
        ->string('property_type', 80, true)
        ->enum('source', ['Website', 'Facebook Ads', 'Google Ads', 'WhatsApp', 'Walk-In', 'Referral', 'MagicBricks', 'Housing', '99acres', 'Manual'], false, 'Manual')
        ->foreignId('assigned_to', true)   // employees.id
        ->enum('status', ['New', 'Contacted', 'Interested', 'Follow Up', 'Site Visit Scheduled', 'Site Visit Completed', 'Negotiation', 'Booking', 'Won', 'Lost'], false, 'New')
        ->date('next_followup_date')
        ->text('notes')
        ->foreignId('created_by', true)
        ->timestamps()
        ->unique('lead_code')
        ->index('assigned_to')
        ->index('status');

    $tables[] = (new Blueprint('lead_activities'))
        ->id()
        ->foreignId('lead_id', false)
        ->enum('type', ['note', 'call', 'whatsapp', 'email', 'sms', 'status_change', 'followup', 'assignment'], false, 'note')
        ->text('description')
        ->string('old_status', 60, true)
        ->string('new_status', 60, true)
        ->foreignId('user_id', true)
        ->datetime('scheduled_at')
        ->datetime('created_at')
        ->index('lead_id')
        ->foreign('lead_id', 'leads', 'id', 'CASCADE');

    $tables[] = (new Blueprint('properties'))
        ->id()
        ->string('project_name', 191)
        ->enum('property_type', ['Apartment', 'Villa', 'Plot', 'Commercial', 'Office', 'Building', 'Tower', 'Penthouse', 'Row House'], false, 'Apartment')
        ->string('location', 191, true)
        ->string('city', 100, true)
        ->decimal('price', 14, 2, true, null)
        ->string('size', 80, true)
        ->string('rera_number', 80, true)
        ->text('amenities')
        ->text('description')
        ->string('brochure', 255, true)
        ->decimal('map_lat', 10, 7, true, null)
        ->decimal('map_lng', 10, 7, true, null)
        ->enum('status', ['Available', 'Hold', 'Booked', 'Sold', 'Cancelled'], false, 'Available')
        ->timestamps()
        ->index('status');

    $tables[] = (new Blueprint('property_images'))
        ->id()
        ->foreignId('property_id', false)
        ->string('file_path', 255)
        ->boolean('is_primary', false)
        ->timestamps()
        ->index('property_id')
        ->foreign('property_id', 'properties', 'id', 'CASCADE');

    $tables[] = (new Blueprint('site_visits'))
        ->id()
        ->string('visit_code', 40)
        ->foreignId('lead_id', true)
        ->foreignId('property_id', true)
        ->foreignId('agent_id', true) // employees.id
        ->datetime('scheduled_at')
        ->enum('status', ['Scheduled', 'Completed', 'Cancelled', 'Rescheduled', 'Booking Done'], false, 'Scheduled')
        ->decimal('check_in_lat', 10, 7, true, null)
        ->decimal('check_in_lng', 10, 7, true, null)
        ->datetime('checked_in_at')
        ->text('feedback')
        ->text('notes')
        ->text('photos')
        ->foreignId('created_by', true)
        ->timestamps()
        ->unique('visit_code')
        ->index('agent_id')
        ->foreign('lead_id', 'leads', 'id', 'SET NULL')
        ->foreign('property_id', 'properties', 'id', 'SET NULL');

    $tables[] = (new Blueprint('bookings'))
        ->id()
        ->string('booking_code', 40)
        ->foreignId('lead_id', true)
        ->foreignId('property_id', true)
        ->string('customer_name', 191)
        ->string('customer_mobile', 30, true)
        ->foreignId('agent_id', true)
        ->decimal('total_amount', 14, 2, false, '0.00')
        ->decimal('booking_amount', 14, 2, false, '0.00')
        ->text('payment_schedule')
        ->enum('agreement_status', ['Pending', 'Drafted', 'Signed'], false, 'Pending')
        ->enum('status', ['Pending', 'Confirmed', 'Cancelled', 'Completed'], false, 'Pending')
        ->date('booking_date')
        ->foreignId('created_by', true)
        ->timestamps()
        ->unique('booking_code')
        ->index('agent_id')
        ->foreign('lead_id', 'leads', 'id', 'SET NULL')
        ->foreign('property_id', 'properties', 'id', 'SET NULL');

    $tables[] = (new Blueprint('payments'))
        ->id()
        ->foreignId('booking_id', false)
        ->decimal('amount', 14, 2, false, '0.00')
        ->date('payment_date')
        ->enum('mode', ['Cash', 'Cheque', 'Bank Transfer', 'UPI', 'Card', 'Other'], false, 'Bank Transfer')
        ->string('reference', 120, true)
        ->text('notes')
        ->foreignId('created_by', true)
        ->timestamps()
        ->index('booking_id')
        ->foreign('booking_id', 'bookings', 'id', 'CASCADE');

    // ---------------------------------------------------------------
    // Sales Targets
    // ---------------------------------------------------------------
    $tables[] = (new Blueprint('targets'))
        ->id()
        ->foreignId('employee_id', false)
        ->foreignId('department_id', true)
        ->foreignId('assigned_by', true)
        ->enum('period_type', ['Daily', 'Weekly', 'Monthly', 'Quarterly', 'Yearly', 'Custom'], false, 'Monthly')
        ->enum('category', ['Calls', 'Follow-Ups', 'Meetings', 'Site Visits', 'Bookings', 'Revenue', 'Collections'], false, 'Revenue')
        ->decimal('target_value', 16, 2, false, '0.00')
        ->decimal('achieved_value', 16, 2, false, '0.00')
        ->date('start_date', false)
        ->date('end_date', false)
        ->enum('status', ['Active', 'Completed', 'Missed', 'Cancelled'], false, 'Active')
        ->text('notes')
        ->timestamps()
        ->index('employee_id')
        ->index('department_id')
        ->foreign('employee_id', 'employees', 'id', 'CASCADE')
        ->foreign('department_id', 'departments', 'id', 'SET NULL');

    $tables[] = (new Blueprint('target_audits'))
        ->id()
        ->foreignId('target_id', false)
        ->decimal('old_value', 16, 2, true, null)
        ->decimal('new_value', 16, 2, true, null)
        ->foreignId('changed_by', true)
        ->text('reason')
        ->datetime('created_at')
        ->index('target_id')
        ->foreign('target_id', 'targets', 'id', 'CASCADE');

    // ---------------------------------------------------------------
    // Payroll
    // ---------------------------------------------------------------
    $tables[] = (new Blueprint('salary_structures'))
        ->id()
        ->foreignId('employee_id', false)
        ->decimal('basic', 12, 2, false, '0.00')
        ->decimal('hra', 12, 2, false, '0.00')
        ->decimal('conveyance', 12, 2, false, '0.00')
        ->decimal('medical', 12, 2, false, '0.00')
        ->decimal('special_allowance', 12, 2, false, '0.00')
        ->decimal('other_allowance', 12, 2, false, '0.00')
        ->decimal('pf', 12, 2, false, '0.00')
        ->decimal('esi', 12, 2, false, '0.00')
        ->decimal('professional_tax', 12, 2, false, '0.00')
        ->decimal('tds', 12, 2, false, '0.00')
        ->date('effective_from')
        ->boolean('is_active', true)
        ->timestamps()
        ->index('employee_id')
        ->foreign('employee_id', 'employees', 'id', 'CASCADE');

    $tables[] = (new Blueprint('salary_revisions'))
        ->id()
        ->foreignId('employee_id', false)
        ->decimal('old_gross', 12, 2, true, null)
        ->decimal('new_gross', 12, 2, true, null)
        ->date('effective_from')
        ->text('reason')
        ->foreignId('approved_by', true)
        ->timestamps()
        ->index('employee_id')
        ->foreign('employee_id', 'employees', 'id', 'CASCADE');

    $tables[] = (new Blueprint('payrolls'))
        ->id()
        ->foreignId('employee_id', false)
        ->integer('month', false)
        ->integer('year', false)
        ->decimal('total_days', 6, 2, false, '0.00')
        ->decimal('paid_days', 6, 2, false, '0.00')
        ->decimal('present_days', 6, 2, false, '0.00')
        ->decimal('absent_days', 6, 2, false, '0.00')
        ->decimal('leave_days', 6, 2, false, '0.00')
        ->decimal('half_days', 6, 2, false, '0.00')
        ->decimal('overtime_hours', 8, 2, false, '0.00')
        ->text('earnings')      // JSON breakdown
        ->text('deductions')    // JSON breakdown
        ->decimal('gross_earnings', 14, 2, false, '0.00')
        ->decimal('total_deductions', 14, 2, false, '0.00')
        ->decimal('net_salary', 14, 2, false, '0.00')
        ->enum('status', ['Draft', 'Pending Approval', 'Approved', 'Locked', 'Paid'], false, 'Draft')
        ->boolean('is_locked', false)
        ->foreignId('processed_by', true)
        ->foreignId('approved_by', true)
        ->text('remarks')
        ->timestamps()
        ->unique('employee_id', 'month', 'year')
        ->index('year')
        ->foreign('employee_id', 'employees', 'id', 'CASCADE');

    $tables[] = (new Blueprint('salary_slip_logs'))
        ->id()
        ->foreignId('payroll_id', false)
        ->foreignId('downloaded_by', true)
        ->string('ip', 64, true)
        ->datetime('created_at')
        ->index('payroll_id')
        ->foreign('payroll_id', 'payrolls', 'id', 'CASCADE');

    // ---------------------------------------------------------------
    // Commission
    // ---------------------------------------------------------------
    $tables[] = (new Blueprint('commissions'))
        ->id()
        ->foreignId('employee_id', false)
        ->foreignId('booking_id', true)
        ->enum('type', ['Agent', 'Manager', 'Project', 'Booking'], false, 'Agent')
        ->decimal('amount', 14, 2, false, '0.00')
        ->enum('status', ['Pending', 'Approved', 'Paid'], false, 'Pending')
        ->text('notes')
        ->foreignId('approved_by', true)
        ->boolean('added_to_payroll', false)
        ->timestamps()
        ->index('employee_id')
        ->foreign('employee_id', 'employees', 'id', 'CASCADE')
        ->foreign('booking_id', 'bookings', 'id', 'SET NULL');

    // ---------------------------------------------------------------
    // Tasks
    // ---------------------------------------------------------------
    $tables[] = (new Blueprint('tasks'))
        ->id()
        ->string('title', 191)
        ->text('description')
        ->enum('type', ['Daily', 'Call', 'Meeting', 'Site Visit', 'Follow-Up', 'Other'], false, 'Other')
        ->foreignId('assigned_to', true) // employees.id
        ->foreignId('assigned_by', true)
        ->foreignId('lead_id', true)
        ->enum('priority', ['Low', 'Medium', 'High', 'Urgent'], false, 'Medium')
        ->datetime('due_date')
        ->enum('status', ['Pending', 'In Progress', 'Completed', 'Overdue', 'Cancelled'], false, 'Pending')
        ->datetime('completed_at')
        ->timestamps()
        ->index('assigned_to')
        ->index('status');

    // ---------------------------------------------------------------
    // Communication templates
    // ---------------------------------------------------------------
    $tables[] = (new Blueprint('message_templates'))
        ->id()
        ->string('name', 150)
        ->enum('channel', ['whatsapp', 'email', 'sms'], false, 'whatsapp')
        ->string('subject', 191, true)
        ->text('body')
        ->string('category', 80, true)
        ->boolean('is_active', true)
        ->timestamps();

    return $tables;
};
