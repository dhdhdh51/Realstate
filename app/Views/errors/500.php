<?php $brand = $brand ?? \App\Models\Setting::branding(); ?>
<div class="d-flex flex-column align-items-center justify-content-center text-center" style="min-height:100vh;padding:30px">
    <div style="font-size:80px;color:var(--maroon)"><i class="bi bi-exclamation-octagon"></i></div>
    <h1 class="fw-bold text-maroon mt-2">500</h1>
    <h4><?= e($title ?? 'Server Error') ?></h4>
    <p class="text-muted"><?= e($message ?? 'Something went wrong. Please try again later.') ?></p>
    <a href="<?= url('/') ?>" class="btn btn-maroon mt-2"><i class="bi bi-house me-1"></i> Go Home</a>
</div>
