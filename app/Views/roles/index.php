<?php /** @var array $roles */ ?>
<div class="card">
    <div class="card-header"><span><i class="bi bi-shield-lock me-2 text-maroon"></i>System Roles</span></div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead><tr><th>Role</th><th>Description</th><th>Permissions</th><th class="text-end">Action</th></tr></thead>
            <tbody>
            <?php foreach ($roles as $r): ?>
                <tr>
                    <td><span class="fw-semibold text-maroon"><?= e($r['name']) ?></span>
                        <?php if ($r['slug'] === 'super_admin'): ?><span class="badge badge-soft badge-warning ms-1">Full Access</span><?php endif; ?>
                    </td>
                    <td class="text-muted small"><?= e($r['description']) ?></td>
                    <td>
                        <?php if ($r['slug'] === 'super_admin'): ?>
                            <span class="kpi-pill"><i class="bi bi-infinity"></i> Unrestricted</span>
                        <?php else: ?>
                            <span class="kpi-pill"><?= (int) $r['permission_count'] ?> permissions</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end">
                        <a href="<?= url('/roles/' . $r['id']) ?>" class="btn btn-sm btn-outline-maroon"><i class="bi bi-pencil me-1"></i> Manage</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<p class="text-muted small mt-2"><i class="bi bi-info-circle me-1"></i> The Boss can grant additional, account-specific permissions to individual users from the <a href="<?= url('/users') ?>">Users</a> page.</p>
