<?php

declare(strict_types=1);

use App\Core\Database;
use App\Models\Role;
use App\Models\Permission;
use App\Models\User;
use App\Models\Setting;
use App\Models\Department;
use App\Models\Shift;
use App\Models\Employee;
use App\Models\LeaveType;
use App\Models\Holiday;
use App\Models\MessageTemplate;
use App\Models\Property;
use App\Models\Lead;

/**
 * Idempotent seeder for default system data.
 * Returns a summary array.
 */
return function (bool $withSamples = true): array {
    $db = Database::instance();
    $summary = [];

    // -----------------------------------------------------------------
    // Roles
    // -----------------------------------------------------------------
    $roles = [
        ['Super Admin / Boss', 'super_admin', 'Unrestricted access to the entire system.'],
        ['Admin', 'admin', 'Access depends on permissions granted by the Boss.'],
        ['HR Admin', 'hr', 'Manages employees, attendance, payroll and onboarding.'],
        ['Department Manager', 'manager', 'Manages only their assigned department / team.'],
        ['Sales Agent', 'sales_agent', 'Handles assigned leads, follow-ups and site visits.'],
        ['Employee', 'employee', 'Self-service profile, attendance and salary slips.'],
    ];
    $roleIds = [];
    foreach ($roles as [$name, $slug, $desc]) {
        $existing = Role::bySlug($slug);
        if ($existing) {
            $roleIds[$slug] = (int) $existing['id'];
        } else {
            $roleIds[$slug] = Role::create([
                'name' => $name, 'slug' => $slug, 'description' => $desc, 'is_system' => 1,
            ]);
        }
    }
    $summary['roles'] = count($roleIds);

    // -----------------------------------------------------------------
    // Permissions (module => [slug => label])
    // -----------------------------------------------------------------
    $permissionCatalog = [
        'Dashboard' => ['dashboard.view' => 'View dashboard'],
        'CRM' => [
            'leads.view' => 'View leads', 'leads.create' => 'Create leads', 'leads.edit' => 'Edit leads',
            'leads.delete' => 'Delete leads', 'leads.assign' => 'Assign / reassign leads', 'leads.export' => 'Export leads',
        ],
        'Properties' => [
            'properties.view' => 'View properties', 'properties.create' => 'Create properties',
            'properties.edit' => 'Edit properties', 'properties.delete' => 'Delete properties',
        ],
        'Site Visits' => [
            'sitevisits.view' => 'View site visits', 'sitevisits.create' => 'Schedule site visits',
            'sitevisits.edit' => 'Edit site visits',
        ],
        'Bookings' => [
            'bookings.view' => 'View bookings', 'bookings.create' => 'Create bookings',
            'bookings.edit' => 'Edit bookings', 'bookings.payments' => 'Manage payments / collections',
        ],
        'Employees' => [
            'employees.view' => 'View employees', 'employees.create' => 'Add employees', 'employees.edit' => 'Edit employees',
            'employees.delete' => 'Deactivate employees', 'employees.documents' => 'Manage employee documents',
            'employees.face' => 'Enroll / reset employee face data',
        ],
        'Departments' => [
            'departments.view' => 'View departments', 'departments.manage' => 'Create / edit / delete departments',
        ],
        'Shifts' => [
            'shifts.view' => 'View shifts & timings', 'shifts.manage' => 'Create / assign shift timings',
        ],
        'Attendance' => [
            'attendance.view' => 'View attendance', 'attendance.mark' => 'Mark attendance',
            'attendance.edit' => 'Edit / override attendance', 'attendance.approve' => 'Approve attendance corrections',
            'attendance.report' => 'View attendance reports',
        ],
        'Leave' => [
            'leave.view' => 'View leave requests', 'leave.apply' => 'Apply for leave',
            'leave.approve' => 'Approve / reject leave',
        ],
        'Targets' => [
            'targets.view_own' => 'View own targets', 'targets.view_team' => 'View team targets',
            'targets.view_all' => 'View all targets', 'targets.assign' => 'Assign targets',
            'targets.edit' => 'Edit / delete targets',
        ],
        'Payroll' => [
            'payroll.view' => 'View payroll', 'payroll.process' => 'Process payroll',
            'payroll.approve' => 'Approve payroll', 'payroll.unlock' => 'Unlock locked payroll',
            'salary.view_own' => 'View own salary slips', 'salary.view_all' => 'View all salary slips',
        ],
        'Commission' => [
            'commission.view' => 'View commissions', 'commission.manage' => 'Manage / approve commissions',
        ],
        'Tasks' => [
            'tasks.view' => 'View tasks', 'tasks.assign' => 'Assign tasks', 'tasks.manage' => 'Manage own tasks',
        ],
        'Communication' => [
            'templates.view' => 'View message templates', 'templates.manage' => 'Manage message templates',
        ],
        'Reports' => ['reports.view' => 'View reports', 'reports.export' => 'Export reports'],
        'Settings' => [
            'settings.branding' => 'Manage branding & company settings',
            'settings.roles' => 'Manage roles & permissions',
            'users.manage' => 'Manage user accounts',
            'audit.view' => 'View audit logs',
        ],
    ];

    $permIdBySlug = [];
    foreach ($permissionCatalog as $module => $perms) {
        foreach ($perms as $slug => $label) {
            $existing = Permission::findBy('slug', $slug);
            if ($existing) {
                $permIdBySlug[$slug] = (int) $existing['id'];
            } else {
                $permIdBySlug[$slug] = Permission::create([
                    'name' => $label, 'slug' => $slug, 'module' => $module, 'description' => $label,
                ]);
            }
        }
    }
    $summary['permissions'] = count($permIdBySlug);

    // -----------------------------------------------------------------
    // Default role -> permission mapping
    // -----------------------------------------------------------------
    $all = array_keys($permIdBySlug);
    $rolePerms = [
        'super_admin' => $all, // also bypasses checks in Auth
        'admin' => array_values(array_filter($all, fn ($p) => !in_array($p, ['settings.roles'], true))),
        'hr' => [
            'dashboard.view', 'employees.view', 'employees.create', 'employees.edit', 'employees.delete',
            'employees.documents', 'employees.face', 'departments.view', 'shifts.view', 'shifts.manage',
            'attendance.view', 'attendance.mark', 'attendance.edit', 'attendance.approve', 'attendance.report',
            'leave.view', 'leave.approve', 'leave.apply', 'payroll.view', 'payroll.process', 'salary.view_all',
            'reports.view', 'tasks.view',
        ],
        'manager' => [
            'dashboard.view', 'leads.view', 'leads.assign', 'sitevisits.view', 'bookings.view',
            'employees.view', 'attendance.view', 'attendance.approve', 'leave.view', 'leave.approve',
            'targets.view_team', 'targets.assign', 'tasks.view', 'tasks.assign', 'reports.view',
            'salary.view_own', 'leave.apply', 'attendance.mark', 'targets.view_own',
        ],
        'sales_agent' => [
            'dashboard.view', 'leads.view', 'leads.edit', 'sitevisits.view', 'sitevisits.create',
            'bookings.view', 'bookings.create', 'attendance.mark', 'leave.apply', 'targets.view_own',
            'salary.view_own', 'tasks.view', 'tasks.manage', 'properties.view',
        ],
        'employee' => [
            'dashboard.view', 'attendance.mark', 'leave.apply', 'salary.view_own', 'tasks.view', 'tasks.manage',
        ],
    ];

    foreach ($rolePerms as $slug => $slugs) {
        $roleId = $roleIds[$slug];
        // Only seed if role has no permissions yet (don't override admin tweaks)
        $existingCount = (int) ($db->selectOne('SELECT COUNT(*) c FROM role_permissions WHERE role_id = ?', [$roleId])['c'] ?? 0);
        if ($existingCount > 0) {
            continue;
        }
        $ids = [];
        foreach ($slugs as $s) {
            if (isset($permIdBySlug[$s])) {
                $ids[] = $permIdBySlug[$s];
            }
        }
        Permission::syncRole($roleId, $ids);
    }

    // -----------------------------------------------------------------
    // Boss user
    // -----------------------------------------------------------------
    if (!User::findBy('email', 'boss@realestate.test')) {
        User::createUser([
            'name' => 'System Boss',
            'email' => 'boss@realestate.test',
            'password' => 'Boss@12345',
            'role_id' => $roleIds['super_admin'],
            'phone' => '9000000000',
            'is_active' => 1,
        ]);
        $summary['boss_login'] = 'boss@realestate.test / Boss@12345';
    }

    // -----------------------------------------------------------------
    // Branding (maroon default)
    // -----------------------------------------------------------------
    $branding = [
        'company_name' => ['Maharaja Realtors', 'branding'],
        'primary_color' => ['#800000', 'branding'],
        'dark_color' => ['#4B0000', 'branding'],
        'light_color' => ['#A52A2A', 'branding'],
        'accent_color' => ['#C9A227', 'branding'],
        'company_address' => ['1st Floor, Crown Tower, MG Road, Bengaluru 560001', 'branding'],
        'company_phone' => ['+91 90000 00000', 'branding'],
        'company_email' => ['info@maharajarealtors.com', 'branding'],
        'gst_number' => ['29ABCDE1234F1Z5', 'branding'],
        'rera_number' => ['PRM/KA/RERA/1251/309/AG/000001', 'branding'],
        'website_url' => ['https://www.maharajarealtors.com', 'branding'],
        'currency_symbol' => ['₹', 'general'],
        'salary_slip_footer' => ['This is a computer-generated salary slip and does not require a signature.', 'payroll'],
        // Attendance rules
        'att_grace_minutes' => ['15', 'attendance'],
        'att_max_late_per_month' => ['3', 'attendance'],
        'att_auto_halfday_after_late' => ['2', 'attendance'],
        'att_min_full_day_hours' => ['8', 'attendance'],
        'att_min_half_day_hours' => ['4', 'attendance'],
        'att_overtime_rate' => ['1.5', 'attendance'],
        'att_auto_absent' => ['1', 'attendance'],
    ];
    foreach ($branding as $key => [$value, $group]) {
        if (Setting::findBy('key_name', $key) === null) {
            Setting::set($key, $value, $group);
        }
    }
    $summary['settings'] = count($branding);

    // -----------------------------------------------------------------
    // Shifts
    // -----------------------------------------------------------------
    if (Shift::count() === 0) {
        Shift::create(['name' => 'General Shift', 'start_time' => '10:00:00', 'end_time' => '19:00:00', 'checkin_grace' => 15, 'weekly_offs' => 'Sunday', 'min_full_day_hours' => 8, 'min_half_day_hours' => 4, 'overtime_eligible' => 1, 'office_location' => 'Head Office', 'office_lat' => 12.9716, 'office_lng' => 77.5946, 'geofence_radius' => 200]);
        Shift::create(['name' => 'Sales Field Shift', 'start_time' => '09:30:00', 'end_time' => '18:30:00', 'checkin_grace' => 15, 'weekly_offs' => 'Sunday', 'min_full_day_hours' => 8, 'min_half_day_hours' => 4, 'field_attendance_allowed' => 1, 'overtime_eligible' => 1, 'office_location' => 'Field', 'geofence_radius' => 500]);
        Shift::create(['name' => 'Telecalling Shift', 'start_time' => '10:00:00', 'end_time' => '18:00:00', 'checkin_grace' => 10, 'weekly_offs' => 'Sunday', 'min_full_day_hours' => 7, 'min_half_day_hours' => 4]);
        Shift::create(['name' => 'Site Visit Team Shift', 'start_time' => '09:00:00', 'end_time' => '19:00:00', 'checkin_grace' => 15, 'weekly_offs' => 'Monday', 'min_full_day_hours' => 8, 'min_half_day_hours' => 4, 'gps_required' => 1, 'field_attendance_allowed' => 1, 'geofence_radius' => 1000]);
        $summary['shifts'] = 4;
    }

    // -----------------------------------------------------------------
    // Departments
    // -----------------------------------------------------------------
    if (Department::count() === 0) {
        foreach (['Sales', 'HR', 'Accounts', 'Marketing', 'Legal', 'Documentation', 'Telecalling', 'Site Visit Team', 'Customer Support', 'Payroll', 'Administration', 'Channel Partner Team'] as $i => $d) {
            Department::create(['name' => $d, 'code' => strtoupper(substr(str_replace(' ', '', $d), 0, 4)) . ($i + 1), 'is_active' => 1]);
        }
        $summary['departments'] = 12;
    }

    // -----------------------------------------------------------------
    // Leave types
    // -----------------------------------------------------------------
    if (LeaveType::count() === 0) {
        LeaveType::create(['name' => 'Casual Leave', 'code' => 'CL', 'is_paid' => 1, 'annual_quota' => 12]);
        LeaveType::create(['name' => 'Sick Leave', 'code' => 'SL', 'is_paid' => 1, 'annual_quota' => 8]);
        LeaveType::create(['name' => 'Earned Leave', 'code' => 'EL', 'is_paid' => 1, 'annual_quota' => 15]);
        LeaveType::create(['name' => 'Unpaid Leave', 'code' => 'LWP', 'is_paid' => 0, 'annual_quota' => 0]);
        LeaveType::create(['name' => 'Comp Off', 'code' => 'CO', 'is_paid' => 1, 'annual_quota' => 0]);
        $summary['leave_types'] = 5;
    }

    // -----------------------------------------------------------------
    // Message templates
    // -----------------------------------------------------------------
    if (MessageTemplate::count() === 0) {
        MessageTemplate::create(['name' => 'New Lead Welcome', 'channel' => 'whatsapp', 'body' => 'Hello {name}, thank you for your interest in {company}. Our advisor will reach out shortly.', 'category' => 'Lead', 'is_active' => 1]);
        MessageTemplate::create(['name' => 'Site Visit Confirmation', 'channel' => 'whatsapp', 'body' => 'Hi {name}, your site visit for {project} is confirmed on {date}. - {company}', 'category' => 'Site Visit', 'is_active' => 1]);
        MessageTemplate::create(['name' => 'Booking Confirmation', 'channel' => 'email', 'subject' => 'Booking Confirmed - {project}', 'body' => 'Dear {name}, your booking for {project} is confirmed. Booking ID: {booking_code}.', 'category' => 'Booking', 'is_active' => 1]);
        MessageTemplate::create(['name' => 'Follow Up Reminder', 'channel' => 'sms', 'body' => 'Hi {name}, just following up regarding {project}. Reply to know more. - {company}', 'category' => 'Lead', 'is_active' => 1]);
        $summary['templates'] = 4;
    }

    // -----------------------------------------------------------------
    // Holidays (current year sample)
    // -----------------------------------------------------------------
    if (Holiday::count() === 0) {
        $y = (int) date('Y');
        Holiday::create(['title' => 'Republic Day', 'holiday_date' => "$y-01-26", 'type' => 'Public', 'is_active' => 1]);
        Holiday::create(['title' => 'Independence Day', 'holiday_date' => "$y-08-15", 'type' => 'Public', 'is_active' => 1]);
        Holiday::create(['title' => 'Gandhi Jayanti', 'holiday_date' => "$y-10-02", 'type' => 'Public', 'is_active' => 1]);
        Holiday::create(['title' => 'Diwali', 'holiday_date' => "$y-11-01", 'type' => 'Company', 'is_active' => 1]);
    }

    // -----------------------------------------------------------------
    // Optional sample data (demo employees, leads, properties)
    // -----------------------------------------------------------------
    if ($withSamples && Employee::count() === 0) {
        require __DIR__ . '/sample_data.php';
        $summary['samples'] = seedSampleData($roleIds);
    }

    return $summary;
};
