<?php /** @var array $brand */ ?>
<div class="auth-wrap">
    <div class="auth-side" style="<?= !empty($brand['login_background']) ? 'background-image:linear-gradient(rgba(75,0,0,.78),rgba(128,0,0,.82)),url(' . e(uploaded($brand['login_background'])) . ')' : '' ?>">
        <div>
            <div class="kpi-pill" style="background:rgba(255,255,255,.15);color:#fff"><i class="bi bi-shield-check"></i> Secure Enterprise Login</div>
            <h1 class="mt-4"><?= e($brand['company_name']) ?></h1>
            <div class="gold-line"></div>
            <p class="lead" style="max-width:460px;opacity:.92">
                Real Estate CRM, HRMS, Payroll, Attendance &amp; Sales Target Management — all in one premium platform.
            </p>
            <ul class="list-unstyled mt-4" style="opacity:.92">
                <li class="mb-2"><i class="bi bi-check-circle-fill text-gold me-2"></i>Face, GPS &amp; Geofence Attendance</li>
                <li class="mb-2"><i class="bi bi-check-circle-fill text-gold me-2"></i>Automated Payroll &amp; Salary Slips</li>
                <li class="mb-2"><i class="bi bi-check-circle-fill text-gold me-2"></i>Role-based CRM &amp; Sales Targets</li>
            </ul>
        </div>
    </div>

    <div class="auth-card-wrap">
        <div class="auth-logo mb-1">
            <?php if (!empty($brand['logo'])): ?>
                <img src="<?= e(uploaded($brand['logo'])) ?>" style="max-height:54px" alt="logo">
            <?php else: ?>
                <?= e($brand['company_name']) ?>
            <?php endif; ?>
            <small>Sign in to your account</small>
        </div>

        <?= \App\Core\View::partial('partials/flash') ?>

        <form method="post" action="<?= url('/login') ?>" class="mt-3">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label required">Email Address</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-envelope text-maroon"></i></span>
                    <input type="email" name="email" class="form-control form-control-lg" value="<?= e(old('email')) ?>" placeholder="you@company.com" autofocus>
                </div>
                <?php if (has_error('email')): ?><div class="text-danger small mt-1"><?= e(error('email')) ?></div><?php endif; ?>
            </div>
            <div class="mb-3">
                <label class="form-label required">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-lock text-maroon"></i></span>
                    <input type="password" name="password" id="password" class="form-control form-control-lg" placeholder="••••••••">
                    <span class="input-group-text bg-white" style="cursor:pointer" onclick="var p=document.getElementById('password');p.type=p.type==='password'?'text':'password'">
                        <i class="bi bi-eye text-muted"></i>
                    </span>
                </div>
            </div>
            <button class="btn btn-maroon btn-lg w-100 mt-2"><i class="bi bi-box-arrow-in-right me-2"></i>Sign In</button>
        </form>

        <div class="login-info-box mt-4">
            <div class="fw-semibold text-maroon mb-1"><i class="bi bi-info-circle me-1"></i>Demo Accounts</div>
            <div>Boss: <code>boss@realestate.test</code> / <code>Boss@12345</code></div>
            <div>HR: <code>hr@realestate.test</code> / <code>Hr@12345</code></div>
            <div>Manager: <code>manager@realestate.test</code> / <code>Manager@12345</code></div>
            <div>Agent: <code>agent1@realestate.test</code> / <code>Agent@12345</code></div>
        </div>

        <p class="text-center text-muted small mt-4 mb-0">
            &copy; <?= date('Y') ?> <?= e($brand['company_name']) ?>. All rights reserved.
        </p>
    </div>
</div>
