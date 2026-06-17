<?php /** @var array $users */ /** @var array $roles */ /** @var array $grouped */ ?>
<div class="d-flex justify-content-end mb-3">
    <button class="btn btn-maroon" data-bs-toggle="modal" data-bs-target="#addUser"><i class="bi bi-person-plus me-1"></i> New User</button>
</div>

<div class="card">
    <div class="card-header"><span><i class="bi bi-person-badge me-2 text-maroon"></i>User Accounts</span></div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td class="fw-semibold"><?= e($u['name']) ?></td>
                    <td class="text-muted"><?= e($u['email']) ?></td>
                    <td><span class="badge badge-soft badge-info"><?= e($u['role_name']) ?></span></td>
                    <td><?= $u['is_active'] ? status_badge('Active') : '<span class="badge badge-soft badge-danger">Inactive</span>' ?></td>
                    <td class="text-end">
                        <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#editUser<?= $u['id'] ?>"><i class="bi bi-pencil"></i></button>
                        <?php if ($u['role_slug'] !== 'super_admin'): ?>
                            <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#perm<?= $u['id'] ?>"><i class="bi bi-key"></i></button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add user modal -->
<div class="modal fade" id="addUser" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <form method="post" action="<?= url('/users') ?>">
        <?= csrf_field() ?>
        <div class="modal-header"><h5 class="modal-title">New User Account</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="mb-2"><label class="form-label required">Full Name</label><input name="name" class="form-control" value="<?= e(old('name')) ?>" required></div>
            <div class="mb-2"><label class="form-label required">Email</label><input type="email" name="email" class="form-control" required></div>
            <div class="mb-2"><label class="form-label required">Password</label><input type="text" name="password" class="form-control" placeholder="Min 8 characters" required></div>
            <div class="mb-2"><label class="form-label">Phone</label><input name="phone" class="form-control"></div>
            <div class="mb-2"><label class="form-label required">Role</label>
                <select name="role_id" class="form-select" required>
                    <option value="">Select role…</option>
                    <?php foreach ($roles as $r): ?><option value="<?= $r['id'] ?>"><?= e($r['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="modal-footer"><button class="btn btn-maroon">Create User</button></div>
    </form>
</div></div></div>

<!-- Edit + permission modals -->
<?php foreach ($users as $u): ?>
    <div class="modal fade" id="editUser<?= $u['id'] ?>" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
        <form method="post" action="<?= url('/users/' . $u['id']) ?>">
            <?= csrf_field() ?>
            <div class="modal-header"><h5 class="modal-title">Edit <?= e($u['name']) ?></h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label">Name</label><input name="name" class="form-control" value="<?= e($u['name']) ?>"></div>
                <div class="mb-2"><label class="form-label">Phone</label><input name="phone" class="form-control" value="<?= e($u['phone']) ?>"></div>
                <div class="mb-2"><label class="form-label">Role</label>
                    <select name="role_id" class="form-select" <?= $u['role_slug'] === 'super_admin' ? 'disabled' : '' ?>>
                        <?php foreach ($roles as $r): ?><option value="<?= $r['id'] ?>" <?= $r['id'] == $u['role_id'] ? 'selected' : '' ?>><?= e($r['name']) ?></option><?php endforeach; ?>
                    </select>
                    <?php if ($u['role_slug'] === 'super_admin'): ?><input type="hidden" name="role_id" value="<?= $u['role_id'] ?>"><?php endif; ?>
                </div>
                <div class="mb-2"><label class="form-label">Reset Password</label><input type="text" name="password" class="form-control" placeholder="Leave blank to keep current"></div>
                <div class="mb-2"><label class="form-label">Status</label>
                    <select name="is_active" class="form-select"><option value="1" <?= $u['is_active'] ? 'selected' : '' ?>>Active</option><option value="0" <?= !$u['is_active'] ? 'selected' : '' ?>>Inactive</option></select>
                </div>
            </div>
            <div class="modal-footer"><button class="btn btn-maroon">Save</button></div>
        </form>
    </div></div></div>

    <?php if ($u['role_slug'] !== 'super_admin'): ?>
    <div class="modal fade" id="perm<?= $u['id'] ?>" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
        <form method="post" action="<?= url('/users/' . $u['id'] . '/permissions') ?>">
            <?= csrf_field() ?>
            <div class="modal-header"><h5 class="modal-title">Extra Permissions · <?= e($u['name']) ?></h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <p class="small text-muted">Grant additional permissions on top of the user's role. Useful when the Boss delegates specific powers (e.g. an Admin who can also manage payroll).</p>
                <div class="row g-2">
                    <?php foreach ($grouped as $module => $perms): ?>
                        <div class="col-md-6">
                            <div class="fw-semibold text-maroon small mt-2"><?= e($module) ?></div>
                            <?php foreach ($perms as $p): ?>
                                <div class="form-check"><input class="form-check-input" type="checkbox" name="permissions[]" value="<?= $p['id'] ?>" id="u<?= $u['id'] ?>p<?= $p['id'] ?>"><label class="form-check-label small" for="u<?= $u['id'] ?>p<?= $p['id'] ?>"><?= e($p['name']) ?></label></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="modal-footer"><button class="btn btn-maroon">Save Permissions</button></div>
        </form>
    </div></div></div>
    <?php endif; ?>
<?php endforeach; ?>
