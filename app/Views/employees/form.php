<?php
/** @var array|null $employee */ /** @var array $departments */ /** @var array $shifts */
/** @var array $managers */ /** @var array $roles */ /** @var string $nextCode */
$isEdit = $employee !== null;
$action = $isEdit ? url('/employees/' . $employee['id']) : url('/employees');
$val = fn (string $k, $d = '') => e($employee[$k] ?? old($k, $d));
$genders = ['Male', 'Female', 'Other'];
$statuses = ['Active', 'Probation', 'Notice Period', 'Resigned', 'Terminated'];
?>
<div class="mb-3"><a href="<?= url('/employees') ?>" class="btn btn-sm btn-light"><i class="bi bi-arrow-left me-1"></i> Back</a></div>

<form method="post" action="<?= $action ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-person me-2 text-maroon"></i>Personal Details</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label required">Full Name</label><input name="full_name" class="form-control" value="<?= $val('full_name') ?>" required></div>
                        <div class="col-md-3"><label class="form-label required">Employee Code</label><input name="employee_code" class="form-control" value="<?= e($employee['employee_code'] ?? $nextCode) ?>" required></div>
                        <div class="col-md-3"><label class="form-label">Gender</label><select name="gender" class="form-select"><option value="">—</option><?php foreach ($genders as $g): ?><option <?= ($employee['gender'] ?? '') === $g ? 'selected' : '' ?>><?= $g ?></option><?php endforeach; ?></select></div>
                        <div class="col-md-4"><label class="form-label required">Mobile</label><input name="mobile" class="form-control" value="<?= $val('mobile') ?>" required></div>
                        <div class="col-md-4"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= $val('email') ?>"></div>
                        <div class="col-md-4"><label class="form-label">Date of Birth</label><input type="date" name="dob" class="form-control" value="<?= $val('dob') ?>"></div>
                        <div class="col-12"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="2"><?= $val('address') ?></textarea></div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-briefcase me-2 text-maroon"></i>Employment</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4"><label class="form-label">Joining Date</label><input type="date" name="joining_date" class="form-control" value="<?= $val('joining_date') ?>"></div>
                        <div class="col-md-4"><label class="form-label">Department</label><select name="department_id" class="form-select"><option value="">—</option><?php foreach ($departments as $d): ?><option value="<?= $d['id'] ?>" <?= ($employee['department_id'] ?? '') == $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?></select></div>
                        <div class="col-md-4"><label class="form-label">Designation</label><input name="designation" class="form-control" value="<?= $val('designation') ?>"></div>
                        <div class="col-md-4"><label class="form-label">Reporting Manager</label><select name="manager_id" class="form-select"><option value="">—</option><?php foreach ($managers as $m): ?><option value="<?= $m['id'] ?>" <?= ($employee['manager_id'] ?? '') == $m['id'] ? 'selected' : '' ?>><?= e($m['full_name']) ?></option><?php endforeach; ?></select></div>
                        <div class="col-md-4"><label class="form-label">Shift / Office Timing</label><select name="shift_id" class="form-select"><option value="">—</option><?php foreach ($shifts as $s): ?><option value="<?= $s['id'] ?>" <?= ($employee['shift_id'] ?? '') == $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
                        <div class="col-md-4"><label class="form-label">Branch / Office</label><input name="branch" class="form-control" value="<?= $val('branch') ?>"></div>
                        <div class="col-md-4"><label class="form-label">Employment Status</label><select name="employment_status" class="form-select"><?php foreach ($statuses as $s): ?><option <?= ($employee['employment_status'] ?? 'Active') === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-bank me-2 text-maroon"></i>Statutory & Bank</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4"><label class="form-label">PAN</label><input name="pan" class="form-control" value="<?= $val('pan') ?>"></div>
                        <div class="col-md-4"><label class="form-label">Aadhaar</label><input name="aadhaar" class="form-control" value="<?= $val('aadhaar') ?>"></div>
                        <div class="col-md-4"><label class="form-label">Bank Name</label><input name="bank_name" class="form-control" value="<?= $val('bank_name') ?>"></div>
                        <div class="col-md-4"><label class="form-label">Account Holder</label><input name="bank_account_name" class="form-control" value="<?= $val('bank_account_name') ?>"></div>
                        <div class="col-md-4"><label class="form-label">Account Number</label><input name="bank_account_number" class="form-control" value="<?= $val('bank_account_number') ?>"></div>
                        <div class="col-md-4"><label class="form-label">IFSC</label><input name="bank_ifsc" class="form-control" value="<?= $val('bank_ifsc') ?>"></div>
                        <div class="col-md-6"><label class="form-label">Emergency Contact Name</label><input name="emergency_contact_name" class="form-control" value="<?= $val('emergency_contact_name') ?>"></div>
                        <div class="col-md-6"><label class="form-label">Emergency Contact Phone</label><input name="emergency_contact_phone" class="form-control" value="<?= $val('emergency_contact_phone') ?>"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-image me-2 text-maroon"></i>Photo</div>
                <div class="card-body text-center">
                    <?php if (!empty($employee['photo'])): ?><img src="<?= e(uploaded($employee['photo'])) ?>" class="rounded mb-2" style="max-height:120px"><?php endif; ?>
                    <input type="file" name="photo" accept="image/*" class="form-control">
                </div>
            </div>

            <?php if (!$isEdit): ?>
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-key me-2 text-maroon"></i>Login Account</div>
                <div class="card-body">
                    <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="create_login" value="1" id="cl" checked><label class="form-check-label" for="cl">Create login for this employee</label></div>
                    <div class="mb-2"><label class="form-label">Role</label><select name="role_id" class="form-select"><?php foreach ($roles as $r): ?><option value="<?= $r['id'] ?>" <?= $r['slug'] === 'employee' ? 'selected' : '' ?>><?= e($r['name']) ?></option><?php endforeach; ?></select></div>
                    <div class="mb-2"><label class="form-label">Login Password</label><input type="text" name="login_password" class="form-control" placeholder="Min 8 chars"></div>
                    <p class="small text-muted mb-0">The employee logs in with their email above.</p>
                </div>
            </div>
            <?php endif; ?>

            <button class="btn btn-maroon w-100"><i class="bi bi-save me-1"></i> <?= $isEdit ? 'Update Employee' : 'Create Employee' ?></button>
        </div>
    </div>
</form>
