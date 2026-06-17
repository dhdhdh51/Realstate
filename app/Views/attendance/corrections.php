<?php /** @var array $pending */ ?>
<div class="card">
    <div class="card-header"><i class="bi bi-pencil-square me-2 text-maroon"></i>Pending Correction Requests</div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead><tr><th>Employee</th><th>Date</th><th>Requested Status</th><th>Times</th><th>Reason</th><th class="text-end">Action</th></tr></thead>
            <tbody>
            <?php foreach ($pending as $c): ?>
                <tr>
                    <td class="fw-semibold"><?= e($c['full_name']) ?><div class="small text-muted"><?= e($c['employee_code']) ?></div></td>
                    <td><?= fmt_date($c['work_date']) ?></td>
                    <td><?= status_badge($c['requested_status'] ?: 'Pending') ?></td>
                    <td class="small"><?= $c['requested_check_in'] ? fmt_date($c['requested_check_in'], 'h:i A') : '—' ?> / <?= $c['requested_check_out'] ? fmt_date($c['requested_check_out'], 'h:i A') : '—' ?></td>
                    <td class="small text-muted"><?= e($c['reason']) ?></td>
                    <td class="text-end" style="min-width:170px">
                        <form method="post" action="<?= url('/attendance/corrections/' . $c['id']) ?>" class="d-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="approve">
                            <button class="btn btn-sm btn-maroon"><i class="bi bi-check-lg"></i> Approve</button>
                        </form>
                        <form method="post" action="<?= url('/attendance/corrections/' . $c['id']) ?>" class="d-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="reject">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($pending)): ?><tr><td colspan="6"><div class="empty-state"><i class="bi bi-check2-all ei"></i><p>No pending correction requests.</p></div></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
