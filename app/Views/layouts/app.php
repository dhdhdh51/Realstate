<?php
/** @var array $brand */
$brand = $brand ?? \App\Models\Setting::branding();
$pageTitle = $pageTitle ?? 'Dashboard';
$user = \App\Core\Auth::user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> &middot; <?= e($brand['company_name']) ?></title>
    <?php if (!empty($brand['favicon'])): ?>
        <link rel="icon" href="<?= e(uploaded($brand['favicon'])) ?>">
    <?php endif; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= asset('css/app.css') ?>" rel="stylesheet">
    <style>
        :root {
            --maroon: <?= e($brand['primary_color']) ?>;
            --maroon-dark: <?= e($brand['dark_color']) ?>;
            --maroon-light: <?= e($brand['light_color']) ?>;
            --gold: <?= e($brand['accent_color']) ?>;
        }
    </style>
</head>
<body>
<div class="app-shell">
    <?= \App\Core\View::partial('partials/sidebar', ['brand' => $brand, 'active' => $active ?? '']) ?>
    <div class="sidebar-backdrop"></div>

    <div class="main-area">
        <header class="topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="sidebar-toggle"><i class="bi bi-list"></i></button>
                <h1 class="page-title"><?= e($pageTitle) ?></h1>
            </div>
            <div class="topbar-actions">
                <a href="<?= url('/attendance') ?>" class="btn btn-sm btn-outline-maroon d-none d-md-inline-flex">
                    <i class="bi bi-fingerprint me-1"></i> Attendance
                </a>
                <div class="dropdown">
                    <a href="#" class="d-flex align-items-center gap-2 text-decoration-none" data-bs-toggle="dropdown">
                        <span class="avatar-circle"><?= e(initials($user['name'] ?? 'U')) ?></span>
                        <span class="d-none d-md-block">
                            <span class="fw-semibold d-block" style="color:var(--maroon-dark);line-height:1.1"><?= e($user['name'] ?? '') ?></span>
                            <small class="text-muted"><?= e(\App\Core\Auth::roleSlug()) ?></small>
                        </span>
                        <i class="bi bi-chevron-down text-muted small"></i>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow">
                        <li><a class="dropdown-item" href="<?= url('/profile') ?>"><i class="bi bi-person me-2"></i>My Profile</a></li>
                        <li><a class="dropdown-item" href="<?= url('/salary-slips') ?>"><i class="bi bi-file-earmark-text me-2"></i>My Salary Slips</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="post" action="<?= url('/logout') ?>" class="px-1">
                                <?= csrf_field() ?>
                                <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="content">
            <?= \App\Core\View::partial('partials/flash') ?>
            <?= $content ?? '' ?>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="<?= asset('js/app.js') ?>"></script>
<?= $scripts ?? '' ?>
</body>
</html>
<?php clear_old(); ?>
