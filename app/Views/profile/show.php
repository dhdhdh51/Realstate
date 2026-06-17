<?php /** @var array $user */ /** @var array|null $employee */ ?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card text-center">
            <div class="card-body">
                <span class="avatar-circle mx-auto" style="width:80px;height:80px;font-size:28px"><?= e(initials($user['name'])) ?></span>
                <h5 class="mt-3 mb-0"><?= e($user['name']) ?></h5>
                <div class="text-muted"><?= e($user['email']) ?></div>
                <span class="badge badge-soft badge-info mt-2"><?= e(\App\Core\Auth::roleSlug()) ?></span>
                <?php if ($employee): ?>
                    <hr>
                    <div class="text-start small">
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">Employee Code</span><span class="fw-semibold"><?= e($employee['employee_code']) ?></span></div>
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">Designation</span><span><?= e($employee['designation'] ?? '—') ?></span></div>
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">Joining Date</span><span><?= fmt_date($employee['joining_date'] ?? null) ?></span></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header"><span><i class="bi bi-person me-2 text-maroon"></i>Account Details</span></div>
            <div class="card-body">
                <form method="post" action="<?= url('/profile') ?>">
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Full Name</label><input name="name" class="form-control" value="<?= e($user['name']) ?>"></div>
                        <div class="col-md-6"><label class="form-label">Phone</label><input name="phone" class="form-control" value="<?= e($user['phone']) ?>"></div>
                        <div class="col-md-6"><label class="form-label">Email</label><input class="form-control" value="<?= e($user['email']) ?>" disabled></div>
                    </div>
                    <button class="btn btn-maroon mt-3"><i class="bi bi-save me-1"></i> Save Changes</button>
                </form>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><span><i class="bi bi-shield-lock me-2 text-maroon"></i>Change Password</span></div>
            <div class="card-body">
                <form method="post" action="<?= url('/profile/password') ?>">
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-md-4"><label class="form-label">Current Password</label><input type="password" name="current_password" class="form-control"></div>
                        <div class="col-md-4"><label class="form-label">New Password</label><input type="password" name="new_password" class="form-control"></div>
                        <div class="col-md-4"><label class="form-label">Confirm</label><input type="password" name="new_password_confirmation" class="form-control"></div>
                    </div>
                    <button class="btn btn-maroon mt-3"><i class="bi bi-key me-1"></i> Update Password</button>
                </form>
            </div>
        </div>
    </div>
</div>
