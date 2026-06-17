<?php
/** @var array $brand */
/** @var string $active */
$active = $active ?? '';
$is = fn (string $k) => $active === $k ? 'active' : '';

// Each item: [route, label, icon, permission]
$menu = [
    'Main' => [
        ['/dashboard', 'Dashboard', 'bi-speedometer2', 'dashboard.view', 'dashboard'],
    ],
    'CRM & Sales' => [
        ['/leads', 'Leads', 'bi-person-lines-fill', 'leads.view', 'leads'],
        ['/properties', 'Properties', 'bi-buildings', 'properties.view', 'properties'],
        ['/site-visits', 'Site Visits', 'bi-geo-alt', 'sitevisits.view', 'sitevisits'],
        ['/bookings', 'Bookings', 'bi-journal-check', 'bookings.view', 'bookings'],
        ['/targets', 'Sales Targets', 'bi-bullseye', 'targets.view_own', 'targets'],
        ['/commissions', 'Commissions', 'bi-cash-coin', 'commission.view', 'commissions'],
        ['/tasks', 'Tasks', 'bi-check2-square', 'tasks.view', 'tasks'],
    ],
    'HR & Attendance' => [
        ['/employees', 'Employees', 'bi-people', 'employees.view', 'employees'],
        ['/departments', 'Departments', 'bi-diagram-3', 'departments.view', 'departments'],
        ['/shifts', 'Shifts & Timing', 'bi-clock-history', 'shifts.view', 'shifts'],
        ['/attendance', 'My Attendance', 'bi-fingerprint', 'attendance.mark', 'attendance'],
        ['/attendance/board', 'Attendance Board', 'bi-calendar2-week', 'attendance.view', 'attendance_board'],
        ['/leaves', 'Leave', 'bi-airplane', 'leave.apply', 'leaves'],
        ['/leaves/manage', 'Leave Approvals', 'bi-check2-circle', 'leave.approve', 'leaves_manage'],
    ],
    'Payroll' => [
        ['/payroll', 'Payroll', 'bi-wallet2', 'payroll.view', 'payroll'],
        ['/salary-slips', 'My Salary Slips', 'bi-receipt', 'salary.view_own', 'salary'],
    ],
    'Reports & Admin' => [
        ['/reports', 'Reports', 'bi-graph-up', 'reports.view', 'reports'],
        ['/templates', 'Message Templates', 'bi-chat-square-text', 'templates.view', 'templates'],
        ['/users', 'Users', 'bi-person-badge', 'users.manage', 'users'],
        ['/roles', 'Roles & Permissions', 'bi-shield-lock', 'settings.roles', 'roles'],
        ['/settings', 'Branding & Settings', 'bi-palette', 'settings.branding', 'settings'],
        ['/audit-logs', 'Audit Logs', 'bi-clipboard-data', 'audit.view', 'audit'],
    ],
];
?>
<aside class="sidebar">
    <div class="sidebar-brand">
        <?php if (!empty($brand['logo'])): ?>
            <img src="<?= e(uploaded($brand['logo'])) ?>" alt="logo">
        <?php else: ?>
            <span class="avatar-circle" style="background:var(--gold)"><i class="bi bi-house-heart-fill"></i></span>
            <span class="brand-text"><?= e($brand['company_name']) ?><small>Real Estate Suite</small></span>
        <?php endif; ?>
    </div>
    <nav class="sidebar-nav">
        <?php foreach ($menu as $section => $items):
            $visible = array_filter($items, fn ($i) => can($i[3]));
            if (!$visible) {
                continue;
            } ?>
            <div class="nav-section"><?= e($section) ?></div>
            <?php foreach ($visible as $item): ?>
                <a href="<?= url($item[0]) ?>" class="<?= $is($item[4]) ?>">
                    <span class="ico"><i class="bi <?= $item[2] ?>"></i></span>
                    <span><?= e($item[1]) ?></span>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>
</aside>
