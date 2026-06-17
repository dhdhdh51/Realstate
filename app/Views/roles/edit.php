<?php /** @var array $role */ /** @var array $grouped */ /** @var array $assigned */ ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="<?= url('/roles') ?>" class="btn btn-sm btn-light"><i class="bi bi-arrow-left me-1"></i> Back to Roles</a>
</div>

<?php if ($role['slug'] === 'super_admin'): ?>
    <div class="alert alert-warning"><i class="bi bi-shield-fill-check me-2"></i>The <strong>Super Admin / Boss</strong> role always has unrestricted access to every module and cannot be limited.</div>
<?php endif; ?>

<form method="post" action="<?= url('/roles/' . $role['id'] . '/permissions') ?>">
    <?= csrf_field() ?>
    <div class="card">
        <div class="card-header">
            <span><i class="bi bi-sliders me-2 text-maroon"></i>Permissions for <strong><?= e($role['name']) ?></strong></span>
            <?php if ($role['slug'] !== 'super_admin'): ?>
                <div>
                    <button type="button" class="btn btn-sm btn-light" onclick="document.querySelectorAll('.perm-check').forEach(c=>c.checked=true)">Select All</button>
                    <button type="button" class="btn btn-sm btn-light" onclick="document.querySelectorAll('.perm-check').forEach(c=>c.checked=false)">Clear</button>
                </div>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <?php foreach ($grouped as $module => $perms): ?>
                    <div class="col-md-6 col-xl-4">
                        <div class="border rounded p-3 h-100">
                            <div class="fw-semibold text-maroon mb-2"><?= e($module) ?></div>
                            <?php foreach ($perms as $p): ?>
                                <div class="form-check">
                                    <input class="form-check-input perm-check" type="checkbox" name="permissions[]" value="<?= $p['id'] ?>"
                                        id="p<?= $p['id'] ?>"
                                        <?= in_array((int) $p['id'], $assigned, true) ? 'checked' : '' ?>
                                        <?= $role['slug'] === 'super_admin' ? 'checked disabled' : '' ?>>
                                    <label class="form-check-label small" for="p<?= $p['id'] ?>"><?= e($p['name']) ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php if ($role['slug'] !== 'super_admin'): ?>
            <div class="card-footer bg-white border-top">
                <button class="btn btn-maroon"><i class="bi bi-save me-1"></i> Save Permissions</button>
            </div>
        <?php endif; ?>
    </div>
</form>
