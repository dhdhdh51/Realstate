<?php $brand = $brand ?? \App\Models\Setting::branding(); ?>
<div class="d-flex flex-column align-items-center justify-content-center text-center" style="min-height:100vh;padding:30px">
    <div style="font-size:80px;color:var(--maroon)"><i class="bi bi-compass"></i></div>
    <h1 class="fw-bold text-maroon mt-2">404</h1>
    <h4><?= e($title ?? 'Page Not Found') ?></h4>
    <p class="text-muted"><?= e($message ?? 'The page you requested could not be found.') ?></p>
    <a href="<?= url('/') ?>" class="btn btn-maroon mt-2"><i class="bi bi-house me-1"></i> Go Home</a>
</div>
