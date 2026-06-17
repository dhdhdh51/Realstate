<?php /** @var array $logs */ ?>
<div class="card"><div class="card-header"><i class="bi bi-clipboard-data me-2 text-maroon"></i>System Audit Trail</div>
<div class="card-body p-0">
    <table class="table table-hover table-sm mb-0">
        <thead><tr><th>When</th><th>User</th><th>Module</th><th>Action</th><th>Description</th><th>IP</th></tr></thead>
        <tbody>
        <?php foreach ($logs as $l): ?>
            <tr>
                <td class="small text-muted" style="white-space:nowrap"><?= fmt_datetime($l['created_at']) ?></td>
                <td class="small fw-semibold"><?= e($l['user_name'] ?? 'System') ?></td>
                <td><span class="badge badge-soft badge-secondary"><?= e($l['module']) ?></span></td>
                <td class="small"><?= e($l['action']) ?></td>
                <td class="small text-muted"><?= e($l['description']) ?></td>
                <td class="small text-muted"><?= e($l['ip']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($logs)): ?><tr><td colspan="6"><div class="empty-state"><i class="bi bi-clipboard ei"></i><p>No audit logs yet.</p></div></td></tr><?php endif; ?>
        </tbody>
    </table>
</div></div>
