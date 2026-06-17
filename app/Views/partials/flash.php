<?php
$success = \App\Core\Session::flash('success');
$errorMsg = \App\Core\Session::flash('error');
$info = \App\Core\Session::flash('info');
?>
<?php if ($success): ?>
    <div class="alert alert-success auto-dismiss d-flex align-items-center" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i><div><?= e($success) ?></div>
    </div>
<?php endif; ?>
<?php if ($errorMsg): ?>
    <div class="alert alert-danger auto-dismiss d-flex align-items-center" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i><div><?= e($errorMsg) ?></div>
    </div>
<?php endif; ?>
<?php if ($info): ?>
    <div class="alert alert-info auto-dismiss d-flex align-items-center" role="alert">
        <i class="bi bi-info-circle-fill me-2"></i><div><?= e($info) ?></div>
    </div>
<?php endif; ?>
