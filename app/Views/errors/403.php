<?php $brand = $brand ?? \App\Models\Setting::branding(); ?>
<div class="d-flex flex-column align-items-center justify-content-center text-center" style="min-height:100vh;padding:30px">
    <div style="font-size:80px;color:var(--maroon)"><i class="bi bi-shield-lock-fill"></i></div>
    <h1 class="fw-bold text-maroon mt-2">403</h1>
    <h4><?= e($title ?? 'Access Denied') ?></h4>
    <p class="text-muted"><?= e($message ?? 'You do not have permission to view this page.') ?></p>
    <a href="<?= url('/dashboard') ?>" class="btn btn-maroon mt-2"><i class="bi bi-house me-1"></i> Back to Dashboard</a>
</div>
