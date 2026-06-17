<?php /** @var array $today */ /** @var string $date */ ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0 text-maroon"><i class="bi bi-calendar2-week me-2"></i>Live Board — <?= fmt_date($date, 'l, d M Y') ?></h5>
    <div>
        <a href="<?= url('/attendance/report') ?>" class="btn btn-sm btn-outline-maroon"><i class="bi bi-file-earmark-bar-graph me-1"></i> Monthly Report</a>
        <?php if (can('attendance.approve')): ?><a href="<?= url('/attendance/corrections') ?>" class="btn btn-sm btn-maroon"><i class="bi bi-pencil-square me-1"></i> Corrections</a><?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead><tr><th>Employee</th><th>Department</th><th>Check In</th><th>Check Out</th><th>Hours</th><th>Method</th><th>Status</th><?php if (can('attendance.edit')): ?><th></th><?php endif; ?></tr></thead>
            <tbody>
            <?php foreach ($today as $a): ?>
                <tr>
                    <td class="fw-semibold"><?= e($a['full_name']) ?><div class="small text-muted"><?= e($a['employee_code']) ?></div></td>
                    <td class="small"><?= e($a['department_name'] ?? '—') ?></td>
                    <td><?= $a['check_in'] ? fmt_date($a['check_in'], 'h:i A') : '—' ?></td>
                    <td><?= $a['check_out'] ? fmt_date($a['check_out'], 'h:i A') : '—' ?></td>
                    <td><?= e($a['working_hours']) ?></td>
                    <td><span class="badge badge-soft badge-secondary"><?= e($a['method']) ?></span><?= $a['is_field'] ? ' <span class="badge badge-soft badge-warning">Field</span>' : '' ?></td>
                    <td><?= status_badge($a['status']) ?></td>
                    <?php if (can('attendance.edit')): ?>
                    <td class="text-end">
                        <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#ov<?= $a['id'] ?>"><i class="bi bi-pencil"></i></button>
                        <div class="modal fade" id="ov<?= $a['id'] ?>" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
                            <form method="post" action="<?= url('/attendance/' . $a['id'] . '/override') ?>">
                                <?= csrf_field() ?>
                                <div class="modal-header"><h5 class="modal-title">Override — <?= e($a['full_name']) ?></h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
                                <div class="modal-body">
                                    <label class="form-label">Status</label>
                                    <select name="status" class="form-select mb-2">
                                        <?php foreach (['Present', 'Late', 'Half Day', 'Absent', 'Leave', 'Weekly Off', 'Holiday', 'Early Checkout', 'Overtime', 'Field Attendance'] as $st): ?>
                                            <option <?= $a['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <label class="form-label">Reason</label><textarea name="reason" class="form-control"><?= e($a['reason']) ?></textarea>
                                </div>
                                <div class="modal-footer"><button class="btn btn-maroon">Save Override</button></div>
                            </form>
                        </div></div></div>
                    </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($today)): ?><tr><td colspan="8"><div class="empty-state"><i class="bi bi-calendar-x ei"></i><p>No attendance marked yet today.</p></div></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
