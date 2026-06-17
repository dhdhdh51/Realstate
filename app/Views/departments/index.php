<?php /** @var array $departments */ /** @var array $employees */ /** @var bool $canManage */ ?>
<?php if ($canManage): ?>
<div class="d-flex justify-content-end mb-3">
    <button class="btn btn-maroon" data-bs-toggle="modal" data-bs-target="#addDept"><i class="bi bi-plus-lg me-1"></i> New Department</button>
</div>
<?php endif; ?>

<div class="row g-3">
    <?php foreach ($departments as $d): ?>
        <div class="col-md-6 col-xl-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h6 class="fw-bold text-maroon mb-1"><?= e($d['name']) ?></h6>
                            <span class="badge badge-soft badge-secondary"><?= e($d['code'] ?? '—') ?></span>
                            <?= $d['is_active'] ? '' : '<span class="badge badge-soft badge-danger">Inactive</span>' ?>
                        </div>
                        <?php if ($canManage): ?>
                        <div class="dropdown">
                            <button class="btn btn-sm btn-light" data-bs-toggle="dropdown"><i class="bi bi-three-dots-vertical"></i></button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#editDept<?= $d['id'] ?>"><i class="bi bi-pencil me-2"></i>Edit</button></li>
                                <li>
                                    <form method="post" action="<?= url('/departments/' . $d['id'] . '/delete') ?>" data-confirm="Delete this department?">
                                        <?= csrf_field() ?>
                                        <button class="dropdown-item text-danger"><i class="bi bi-trash me-2"></i>Delete</button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                        <?php endif; ?>
                    </div>
                    <p class="text-muted small mt-2 mb-3"><?= e($d['description'] ?: 'No description.') ?></p>
                    <div class="d-flex justify-content-between border-top pt-2">
                        <span class="small text-muted"><i class="bi bi-person-badge me-1"></i><?= e($d['manager_name'] ?? 'No manager') ?></span>
                        <span class="kpi-pill"><i class="bi bi-people"></i> <?= (int) $d['employee_count'] ?></span>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($canManage): ?>
        <div class="modal fade" id="editDept<?= $d['id'] ?>" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
            <form method="post" action="<?= url('/departments/' . $d['id']) ?>">
                <?= csrf_field() ?>
                <div class="modal-header"><h5 class="modal-title">Edit Department</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-2"><label class="form-label">Name</label><input name="name" class="form-control" value="<?= e($d['name']) ?>"></div>
                    <div class="mb-2"><label class="form-label">Code</label><input name="code" class="form-control" value="<?= e($d['code']) ?>"></div>
                    <div class="mb-2"><label class="form-label">Description</label><textarea name="description" class="form-control"><?= e($d['description']) ?></textarea></div>
                    <div class="mb-2"><label class="form-label">Department Manager</label>
                        <select name="manager_id" class="form-select">
                            <option value="">— None —</option>
                            <?php foreach ($employees as $emp): ?><option value="<?= $emp['id'] ?>" <?= $emp['id'] == $d['manager_id'] ? 'selected' : '' ?>><?= e($emp['full_name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2"><label class="form-label">Status</label><select name="is_active" class="form-select"><option value="1" <?= $d['is_active'] ? 'selected' : '' ?>>Active</option><option value="0" <?= !$d['is_active'] ? 'selected' : '' ?>>Inactive</option></select></div>
                </div>
                <div class="modal-footer"><button class="btn btn-maroon">Save</button></div>
            </form>
        </div></div></div>
        <?php endif; ?>
    <?php endforeach; ?>
</div>

<?php if ($canManage): ?>
<div class="modal fade" id="addDept" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <form method="post" action="<?= url('/departments') ?>">
        <?= csrf_field() ?>
        <div class="modal-header"><h5 class="modal-title">New Department</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="mb-2"><label class="form-label required">Name</label><input name="name" class="form-control" required></div>
            <div class="mb-2"><label class="form-label">Code</label><input name="code" class="form-control"></div>
            <div class="mb-2"><label class="form-label">Description</label><textarea name="description" class="form-control"></textarea></div>
            <div class="mb-2"><label class="form-label">Department Manager</label>
                <select name="manager_id" class="form-select"><option value="">— None —</option>
                    <?php foreach ($employees as $emp): ?><option value="<?= $emp['id'] ?>"><?= e($emp['full_name']) ?></option><?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="modal-footer"><button class="btn btn-maroon">Create</button></div>
    </form>
</div></div></div>
<?php endif; ?>
