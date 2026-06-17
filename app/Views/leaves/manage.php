<?php /** @var array $leaves */ ?>
<div class="card">
    <div class="card-header"><i class="bi bi-check2-circle me-2 text-maroon"></i>Leave Requests</div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead><tr><th>Employee</th><th>Type</th><th>Period</th><th>Days</th><th>Reason</th><th>Status</th><th class="text-end">Action</th></tr></thead>
            <tbody>
            <?php foreach ($leaves as $l): ?>
                <tr>
                    <td class="fw-semibold"><?= e($l['full_name']) ?><div class="small text-muted"><?= e($l['employee_code']) ?></div></td>
                    <td><?= e($l['type_name']) ?></td>
                    <td class="small"><?= fmt_date($l['from_date']) ?> → <?= fmt_date($l['to_date']) ?></td>
                    <td><?= e($l['days']) ?></td>
                    <td class="small text-muted" style="max-width:220px"><?= e($l['reason']) ?></td>
                    <td><?= status_badge($l['status']) ?></td>
                    <td class="text-end" style="min-width:160px">
                        <?php if (in_array($l['status'], ['Pending', 'Manager Approved'], true)): ?>
                            <form method="post" action="<?= url('/leaves/' . $l['id'] . '/approve') ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-sm btn-maroon"><i class="bi bi-check-lg"></i> Approve</button></form>
                            <form method="post" action="<?= url('/leaves/' . $l['id'] . '/reject') ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg"></i></button></form>
                        <?php else: ?>
                            <span class="small text-muted">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($leaves)): ?><tr><td colspan="7"><div class="empty-state"><i class="bi bi-airplane ei"></i><p>No leave requests.</p></div></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
