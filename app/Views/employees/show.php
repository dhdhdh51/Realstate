<?php
/** @var array $employee */ /** @var array $documents */ /** @var array|null $salary */
/** @var array|null $shift */ /** @var array|null $face */
/** @var bool $canSalary */ /** @var bool $canFace */ /** @var bool $canDocs */
use App\Models\SalaryStructure;
$docTypes = ['Aadhaar', 'PAN', 'Bank Passbook', 'Offer Letter', 'Appointment Letter', 'Experience Letter', 'Resume', 'Other'];
?>
<div class="d-flex justify-content-between mb-3">
    <a href="<?= url('/employees') ?>" class="btn btn-sm btn-light"><i class="bi bi-arrow-left me-1"></i> Back</a>
    <div>
        <?php if ($canFace): ?><a href="<?= url('/employees/' . $employee['id'] . '/face') ?>" class="btn btn-sm btn-outline-maroon"><i class="bi bi-person-bounding-box me-1"></i> Face Enrollment</a><?php endif; ?>
        <?php if (can('employees.edit')): ?><a href="<?= url('/employees/' . $employee['id'] . '/edit') ?>" class="btn btn-sm btn-maroon"><i class="bi bi-pencil me-1"></i> Edit</a><?php endif; ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card mb-3 text-center">
            <div class="card-body">
                <?php if (!empty($employee['photo'])): ?>
                    <img src="<?= e(uploaded($employee['photo'])) ?>" class="rounded-circle mb-2" style="width:96px;height:96px;object-fit:cover">
                <?php else: ?>
                    <span class="avatar-circle mx-auto" style="width:96px;height:96px;font-size:32px"><?= e(initials($employee['full_name'])) ?></span>
                <?php endif; ?>
                <h5 class="mt-2 mb-0"><?= e($employee['full_name']) ?></h5>
                <div class="text-muted"><?= e($employee['designation'] ?? '—') ?></div>
                <?= status_badge($employee['employment_status']) ?>
                <hr>
                <div class="text-start small">
                    <?php
                    $fields = [
                        'Employee Code' => $employee['employee_code'], 'Department' => $employee['department_name'] ?? '—',
                        'Mobile' => $employee['mobile'], 'Email' => $employee['email'] ?? '—',
                        'Manager' => $employee['manager_name'] ?? '—', 'Branch' => $employee['branch'] ?? '—',
                        'Joining Date' => fmt_date($employee['joining_date']), 'Login Role' => $employee['role_name'] ?? 'No login',
                    ];
                    foreach ($fields as $k => $v): ?>
                        <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted"><?= e($k) ?></span><span class="fw-semibold text-end"><?= e($v) ?></span></div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-person-bounding-box me-2 text-maroon"></i>Face Enrollment</div>
            <div class="card-body text-center">
                <?php if ($face): ?>
                    <span class="badge badge-soft badge-success"><i class="bi bi-check-circle me-1"></i>Enrolled</span>
                    <p class="small text-muted mt-2 mb-0">Secured biometric template active. Used for face attendance verification.</p>
                <?php else: ?>
                    <span class="badge badge-soft badge-warning">Not Enrolled</span>
                    <p class="small text-muted mt-2 mb-0">No face template registered yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <ul class="nav nav-pills mb-3">
            <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tab-timing"><i class="bi bi-clock me-1"></i> Office Timing</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-salary"><i class="bi bi-wallet2 me-1"></i> Salary</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-docs"><i class="bi bi-folder me-1"></i> Documents</button></li>
            <?php if (can('employees.delete')): ?><li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-exit"><i class="bi bi-box-arrow-right me-1"></i> Exit</button></li><?php endif; ?>
        </ul>

        <div class="tab-content">
            <!-- Timing -->
            <div class="tab-pane fade show active" id="tab-timing">
                <div class="card"><div class="card-body">
                    <?php if ($shift): ?>
                        <h6 class="text-maroon"><?= e($shift['name']) ?></h6>
                        <div class="row g-3">
                            <div class="col-md-3"><div class="text-muted small">Start</div><div class="fw-bold"><?= fmt_date('2000-01-01 ' . $shift['start_time'], 'h:i A') ?></div></div>
                            <div class="col-md-3"><div class="text-muted small">End</div><div class="fw-bold"><?= fmt_date('2000-01-01 ' . $shift['end_time'], 'h:i A') ?></div></div>
                            <div class="col-md-3"><div class="text-muted small">Grace</div><div class="fw-bold"><?= (int) $shift['checkin_grace'] ?> min</div></div>
                            <div class="col-md-3"><div class="text-muted small">Weekly Off</div><div class="fw-bold"><?= e($shift['weekly_offs']) ?></div></div>
                            <div class="col-md-3"><div class="text-muted small">Full Day</div><div class="fw-bold"><?= e($shift['min_full_day_hours']) ?>h</div></div>
                            <div class="col-md-3"><div class="text-muted small">Half Day</div><div class="fw-bold"><?= e($shift['min_half_day_hours']) ?>h</div></div>
                            <div class="col-md-6"><div class="text-muted small">Flags</div>
                                <?php if ($shift['field_attendance_allowed']): ?><span class="badge badge-soft badge-warning">Field</span><?php endif; ?>
                                <?php if ($shift['gps_required']): ?><span class="badge badge-soft badge-success">GPS</span><?php endif; ?>
                                <?php if ($shift['overtime_eligible']): ?><span class="badge badge-soft badge-info">OT</span><?php endif; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="empty-state"><i class="bi bi-clock ei"></i><p>No shift assigned. Edit the employee to assign office timing.</p></div>
                    <?php endif; ?>
                </div></div>
            </div>

            <!-- Salary -->
            <div class="tab-pane fade" id="tab-salary">
                <div class="card"><div class="card-body">
                    <?php if (!$canSalary): ?>
                        <div class="empty-state"><i class="bi bi-lock ei"></i><p>You do not have permission to view salary details.</p></div>
                    <?php else: ?>
                        <form method="post" action="<?= url('/employees/' . $employee['id'] . '/salary') ?>">
                            <?= csrf_field() ?>
                            <div class="row g-3">
                                <div class="col-md-6"><h6 class="text-maroon">Earnings</h6>
                                    <?php foreach (['basic' => 'Basic', 'hra' => 'HRA', 'conveyance' => 'Conveyance', 'medical' => 'Medical', 'special_allowance' => 'Special Allowance', 'other_allowance' => 'Other Allowance'] as $k => $l): ?>
                                        <div class="input-group input-group-sm mb-2"><span class="input-group-text" style="min-width:140px"><?= $l ?></span><input type="number" step="0.01" name="<?= $k ?>" class="form-control" value="<?= e($salary[$k] ?? 0) ?>"></div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="col-md-6"><h6 class="text-maroon">Deductions</h6>
                                    <?php foreach (['pf' => 'PF', 'esi' => 'ESI', 'professional_tax' => 'Prof. Tax', 'tds' => 'TDS'] as $k => $l): ?>
                                        <div class="input-group input-group-sm mb-2"><span class="input-group-text" style="min-width:140px"><?= $l ?></span><input type="number" step="0.01" name="<?= $k ?>" class="form-control" value="<?= e($salary[$k] ?? 0) ?>"></div>
                                    <?php endforeach; ?>
                                    <div class="input-group input-group-sm mb-2"><span class="input-group-text" style="min-width:140px">Effective From</span><input type="date" name="effective_from" class="form-control" value="<?= e($salary['effective_from'] ?? today()) ?>"></div>
                                </div>
                            </div>
                            <?php if ($salary): ?>
                                <div class="alert alert-light border mt-2 mb-2 small">Gross: <strong><?= money(SalaryStructure::grossEarnings($salary)) ?></strong> &middot; Fixed Deductions: <strong><?= money(SalaryStructure::fixedDeductions($salary)) ?></strong></div>
                            <?php endif; ?>
                            <button class="btn btn-maroon"><i class="bi bi-save me-1"></i> Save Salary Structure</button>
                        </form>
                    <?php endif; ?>
                </div></div>
            </div>

            <!-- Documents -->
            <div class="tab-pane fade" id="tab-docs">
                <div class="card"><div class="card-body">
                    <?php if ($canDocs): ?>
                        <form method="post" action="<?= url('/employees/' . $employee['id'] . '/documents') ?>" enctype="multipart/form-data" class="row g-2 align-items-end mb-3">
                            <?= csrf_field() ?>
                            <div class="col-md-4"><label class="form-label">Type</label><select name="doc_type" class="form-select"><?php foreach ($docTypes as $t): ?><option><?= $t ?></option><?php endforeach; ?></select></div>
                            <div class="col-md-5"><label class="form-label">File</label><input type="file" name="document" class="form-control"></div>
                            <div class="col-md-3"><button class="btn btn-maroon w-100"><i class="bi bi-upload me-1"></i> Upload</button></div>
                        </form>
                    <?php endif; ?>
                    <table class="table table-sm">
                        <thead><tr><th>Type</th><th>File</th><th>Uploaded</th></tr></thead>
                        <tbody>
                        <?php foreach ($documents as $d): ?>
                            <tr><td><?= e($d['doc_type']) ?></td><td><a href="<?= e(uploaded($d['file_path'])) ?>" target="_blank"><?= e($d['original_name'] ?? 'View') ?></a></td><td class="small text-muted"><?= fmt_date($d['created_at']) ?></td></tr>
                        <?php endforeach; ?>
                        <?php if (empty($documents)): ?><tr><td colspan="3" class="text-center text-muted py-3">No documents uploaded.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div></div>
            </div>

            <!-- Exit -->
            <?php if (can('employees.delete')): ?>
            <div class="tab-pane fade" id="tab-exit">
                <div class="card border-danger"><div class="card-body">
                    <h6 class="text-danger">Exit / Deactivate Employee</h6>
                    <form method="post" action="<?= url('/employees/' . $employee['id'] . '/deactivate') ?>" data-confirm="Mark this employee as exited? Their login will be disabled.">
                        <?= csrf_field() ?>
                        <div class="row g-2 align-items-end">
                            <div class="col-md-5"><label class="form-label">Status</label><select name="status" class="form-select"><option>Resigned</option><option>Terminated</option><option>Notice Period</option></select></div>
                            <div class="col-md-4"><label class="form-label">Exit Date</label><input type="date" name="exit_date" class="form-control" value="<?= today() ?>"></div>
                            <div class="col-md-3"><button class="btn btn-danger w-100">Process Exit</button></div>
                        </div>
                    </form>
                </div></div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
