<?php

declare(strict_types=1);

use App\Core\Router;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\UserController;
use App\Controllers\RoleController;
use App\Controllers\DepartmentController;
use App\Controllers\ShiftController;
use App\Controllers\EmployeeController;
use App\Controllers\FaceController;
use App\Controllers\AttendanceController;
use App\Controllers\LeaveController;
use App\Controllers\LeadController;
use App\Controllers\PropertyController;
use App\Controllers\SiteVisitController;
use App\Controllers\BookingController;
use App\Controllers\TargetController;
use App\Controllers\PayrollController;
use App\Controllers\CommissionController;
use App\Controllers\TaskController;
use App\Controllers\TemplateController;
use App\Controllers\ReportController;
use App\Controllers\SettingController;
use App\Controllers\AuditController;
use App\Controllers\ProfileController;

return function (Router $r): void {
    // ---- Guest ----
    $r->get('/', [AuthController::class, 'redirectRoot']);
    $r->get('/login', [AuthController::class, 'showLogin'], ['guest']);
    $r->post('/login', [AuthController::class, 'login'], ['guest']);
    $r->post('/logout', [AuthController::class, 'logout']);

    // ---- Authenticated app ----
    $r->group(['auth', 'active'], function (Router $r) {
        $r->get('/dashboard', [DashboardController::class, 'index'], ['permission:dashboard.view']);

        // Profile (self-service)
        $r->get('/profile', [ProfileController::class, 'show']);
        $r->post('/profile', [ProfileController::class, 'update']);
        $r->post('/profile/password', [ProfileController::class, 'changePassword']);

        // ---- CRM: Leads ----
        $r->get('/leads', [LeadController::class, 'index'], ['permission:leads.view']);
        $r->get('/leads/create', [LeadController::class, 'create'], ['permission:leads.create']);
        $r->post('/leads', [LeadController::class, 'store'], ['permission:leads.create']);
        $r->get('/leads/{id}', [LeadController::class, 'show'], ['permission:leads.view']);
        $r->get('/leads/{id}/edit', [LeadController::class, 'edit'], ['permission:leads.edit']);
        $r->post('/leads/{id}', [LeadController::class, 'update'], ['permission:leads.edit']);
        $r->post('/leads/{id}/activity', [LeadController::class, 'addActivity'], ['permission:leads.view']);
        $r->post('/leads/{id}/status', [LeadController::class, 'changeStatus'], ['permission:leads.edit']);
        $r->post('/leads/{id}/assign', [LeadController::class, 'assign'], ['permission:leads.assign']);
        $r->post('/leads/{id}/delete', [LeadController::class, 'destroy'], ['permission:leads.delete']);

        // ---- Properties ----
        $r->get('/properties', [PropertyController::class, 'index'], ['permission:properties.view']);
        $r->get('/properties/create', [PropertyController::class, 'create'], ['permission:properties.create']);
        $r->post('/properties', [PropertyController::class, 'store'], ['permission:properties.create']);
        $r->get('/properties/{id}', [PropertyController::class, 'show'], ['permission:properties.view']);
        $r->get('/properties/{id}/edit', [PropertyController::class, 'edit'], ['permission:properties.edit']);
        $r->post('/properties/{id}', [PropertyController::class, 'update'], ['permission:properties.edit']);
        $r->post('/properties/{id}/delete', [PropertyController::class, 'destroy'], ['permission:properties.delete']);

        // ---- Site Visits ----
        $r->get('/site-visits', [SiteVisitController::class, 'index'], ['permission:sitevisits.view']);
        $r->get('/site-visits/create', [SiteVisitController::class, 'create'], ['permission:sitevisits.create']);
        $r->post('/site-visits', [SiteVisitController::class, 'store'], ['permission:sitevisits.create']);
        $r->post('/site-visits/{id}', [SiteVisitController::class, 'update'], ['permission:sitevisits.edit']);
        $r->post('/site-visits/{id}/checkin', [SiteVisitController::class, 'checkin'], ['permission:sitevisits.edit']);

        // ---- Bookings ----
        $r->get('/bookings', [BookingController::class, 'index'], ['permission:bookings.view']);
        $r->get('/bookings/create', [BookingController::class, 'create'], ['permission:bookings.create']);
        $r->post('/bookings', [BookingController::class, 'store'], ['permission:bookings.create']);
        $r->get('/bookings/{id}', [BookingController::class, 'show'], ['permission:bookings.view']);
        $r->post('/bookings/{id}', [BookingController::class, 'update'], ['permission:bookings.edit']);
        $r->post('/bookings/{id}/payment', [BookingController::class, 'addPayment'], ['permission:bookings.payments']);

        // ---- Departments ----
        $r->get('/departments', [DepartmentController::class, 'index'], ['permission:departments.view']);
        $r->post('/departments', [DepartmentController::class, 'store'], ['permission:departments.manage']);
        $r->post('/departments/{id}', [DepartmentController::class, 'update'], ['permission:departments.manage']);
        $r->post('/departments/{id}/delete', [DepartmentController::class, 'destroy'], ['permission:departments.manage']);

        // ---- Shifts ----
        $r->get('/shifts', [ShiftController::class, 'index'], ['permission:shifts.view']);
        $r->post('/shifts', [ShiftController::class, 'store'], ['permission:shifts.manage']);
        $r->post('/shifts/{id}', [ShiftController::class, 'update'], ['permission:shifts.manage']);
        $r->post('/shifts/{id}/delete', [ShiftController::class, 'destroy'], ['permission:shifts.manage']);

        // ---- Employees ----
        $r->get('/employees', [EmployeeController::class, 'index'], ['permission:employees.view']);
        $r->get('/employees/create', [EmployeeController::class, 'create'], ['permission:employees.create']);
        $r->post('/employees', [EmployeeController::class, 'store'], ['permission:employees.create']);
        $r->get('/employees/{id}', [EmployeeController::class, 'show'], ['permission:employees.view']);
        $r->get('/employees/{id}/edit', [EmployeeController::class, 'edit'], ['permission:employees.edit']);
        $r->post('/employees/{id}', [EmployeeController::class, 'update'], ['permission:employees.edit']);
        $r->post('/employees/{id}/documents', [EmployeeController::class, 'uploadDocument'], ['permission:employees.documents']);
        $r->post('/employees/{id}/salary', [EmployeeController::class, 'saveSalary'], ['permission:payroll.process']);
        $r->post('/employees/{id}/deactivate', [EmployeeController::class, 'deactivate'], ['permission:employees.delete']);

        // ---- Face enrollment ----
        $r->get('/employees/{id}/face', [FaceController::class, 'show'], ['permission:employees.face']);
        $r->post('/employees/{id}/face/enroll', [FaceController::class, 'enroll'], ['permission:employees.face']);
        $r->post('/employees/{id}/face/reset', [FaceController::class, 'reset'], ['permission:employees.face']);

        // ---- Attendance ----
        $r->get('/attendance', [AttendanceController::class, 'index'], ['permission:attendance.mark']);
        $r->post('/attendance/check-in', [AttendanceController::class, 'checkIn'], ['permission:attendance.mark']);
        $r->post('/attendance/check-out', [AttendanceController::class, 'checkOut'], ['permission:attendance.mark']);
        $r->get('/attendance/board', [AttendanceController::class, 'board'], ['permission:attendance.view']);
        $r->get('/attendance/report', [AttendanceController::class, 'report'], ['permission:attendance.report']);
        $r->post('/attendance/correction', [AttendanceController::class, 'requestCorrection'], ['permission:attendance.mark']);
        $r->get('/attendance/corrections', [AttendanceController::class, 'corrections'], ['permission:attendance.approve']);
        $r->post('/attendance/corrections/{id}', [AttendanceController::class, 'resolveCorrection'], ['permission:attendance.approve']);
        $r->post('/attendance/{id}/override', [AttendanceController::class, 'override'], ['permission:attendance.edit']);

        // ---- Leave ----
        $r->get('/leaves', [LeaveController::class, 'index'], ['permission:leave.apply']);
        $r->post('/leaves', [LeaveController::class, 'store'], ['permission:leave.apply']);
        $r->get('/leaves/manage', [LeaveController::class, 'manage'], ['permission:leave.approve']);
        $r->post('/leaves/{id}/approve', [LeaveController::class, 'approve'], ['permission:leave.approve']);
        $r->post('/leaves/{id}/reject', [LeaveController::class, 'reject'], ['permission:leave.approve']);

        // ---- Targets ----
        $r->get('/targets', [TargetController::class, 'index'], ['permission:targets.view_own']);
        $r->get('/targets/create', [TargetController::class, 'create'], ['permission:targets.assign']);
        $r->post('/targets', [TargetController::class, 'store'], ['permission:targets.assign']);
        $r->post('/targets/{id}', [TargetController::class, 'update'], ['permission:targets.edit']);
        $r->post('/targets/{id}/delete', [TargetController::class, 'destroy'], ['permission:targets.edit']);

        // ---- Payroll ----
        $r->get('/payroll', [PayrollController::class, 'index'], ['permission:payroll.view']);
        $r->post('/payroll/process', [PayrollController::class, 'process'], ['permission:payroll.process']);
        $r->get('/payroll/{id}', [PayrollController::class, 'show'], ['permission:payroll.view']);
        $r->post('/payroll/{id}/approve', [PayrollController::class, 'approve'], ['permission:payroll.approve']);
        $r->post('/payroll/{id}/lock', [PayrollController::class, 'lock'], ['permission:payroll.approve']);
        $r->post('/payroll/{id}/unlock', [PayrollController::class, 'unlock'], ['permission:payroll.unlock']);

        // ---- Salary slips ----
        $r->get('/salary-slips', [PayrollController::class, 'mySlips'], ['permission:salary.view_own']);
        $r->get('/payroll/{id}/slip', [PayrollController::class, 'slip'], ['permission:salary.view_own']);

        // ---- Commission ----
        $r->get('/commissions', [CommissionController::class, 'index'], ['permission:commission.view']);
        $r->post('/commissions', [CommissionController::class, 'store'], ['permission:commission.manage']);
        $r->post('/commissions/{id}/status', [CommissionController::class, 'updateStatus'], ['permission:commission.manage']);

        // ---- Tasks ----
        $r->get('/tasks', [TaskController::class, 'index'], ['permission:tasks.view']);
        $r->post('/tasks', [TaskController::class, 'store'], ['permission:tasks.assign']);
        $r->post('/tasks/{id}/status', [TaskController::class, 'updateStatus'], ['permission:tasks.view']);

        // ---- Templates ----
        $r->get('/templates', [TemplateController::class, 'index'], ['permission:templates.view']);
        $r->post('/templates', [TemplateController::class, 'store'], ['permission:templates.manage']);
        $r->post('/templates/{id}', [TemplateController::class, 'update'], ['permission:templates.manage']);
        $r->post('/templates/{id}/delete', [TemplateController::class, 'destroy'], ['permission:templates.manage']);

        // ---- Reports ----
        $r->get('/reports', [ReportController::class, 'index'], ['permission:reports.view']);

        // ---- Users & Roles ----
        $r->get('/users', [UserController::class, 'index'], ['permission:users.manage']);
        $r->post('/users', [UserController::class, 'store'], ['permission:users.manage']);
        $r->post('/users/{id}', [UserController::class, 'update'], ['permission:users.manage']);
        $r->post('/users/{id}/permissions', [UserController::class, 'savePermissions'], ['permission:users.manage']);
        $r->get('/roles', [RoleController::class, 'index'], ['permission:settings.roles']);
        $r->get('/roles/{id}', [RoleController::class, 'edit'], ['permission:settings.roles']);
        $r->post('/roles/{id}/permissions', [RoleController::class, 'savePermissions'], ['permission:settings.roles']);

        // ---- Settings / Branding ----
        $r->get('/settings', [SettingController::class, 'index'], ['permission:settings.branding']);
        $r->post('/settings/branding', [SettingController::class, 'saveBranding'], ['permission:settings.branding']);
        $r->post('/settings/attendance', [SettingController::class, 'saveAttendance'], ['permission:settings.branding']);
        $r->post('/settings/holidays', [SettingController::class, 'saveHoliday'], ['permission:settings.branding']);

        // ---- Audit logs ----
        $r->get('/audit-logs', [AuditController::class, 'index'], ['permission:audit.view']);
    });
};
