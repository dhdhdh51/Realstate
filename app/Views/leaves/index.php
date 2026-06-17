<?php /** @var array $types */ /** @var array $balances */ /** @var array $leaves */ ?>
<div class="row g-3 mb-1">
    <?php foreach ($balances as $b): $remaining = (float) $b['allocated'] - (float) $b['used']; ?>
        <div class="col-6 col-md-3">
            <div class="card stat-card accent h-100"><div class="card-body">
                <div class="stat-value"><?= e($remaining) ?></div>
                <div class="stat-label"><?= e($b['type_name']) ?> left</div>
                <div class="small text-muted mt-1"><?= e($b['used']) ?> used / <?= e($b['allocated']) ?></div>
            </div></div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mt-1">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-airplane me-2 text-maroon"></i>Apply for Leave</div>
            <div class="card-body">
                <form method="post" action="<?= url('/leaves') ?>">
                    <?= csrf_field() ?>
                    <div class="mb-2"><label class="form-label required">Leave Type</label>
                        <select name="leave_type_id" class="form-select" required>
                            <?php foreach ($types as $t): ?><option value="<?= $t['id'] ?>"><?= e($t['name']) ?><?= $t['is_paid'] ? '' : ' (Unpaid)' ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2">
                        <div class="col-6"><label class="form-label required">From</label><input type="date" name="from_date" class="form-control" required></div>
                        <div class="col-6"><label class="form-label required">To</label><input type="date" name="to_date" class="form-control" required></div>
                    </div>
                    <div class="mt-2"><label class="form-label required">Reason</label><textarea name="reason" class="form-control" rows="3" required></textarea></div>
                    <button class="btn btn-maroon w-100 mt-3"><i class="bi bi-send me-1"></i> Submit Application</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><i class="bi bi-list-check me-2 text-maroon"></i>My Leave History</div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Type</th><th>From</th><th>To</th><th>Days</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($leaves as $l): ?>
                        <tr>
                            <td><?= e($l['type_name']) ?> <?= $l['is_paid'] ? '' : '<span class="badge badge-soft badge-secondary">Unpaid</span>' ?></td>
                            <td><?= fmt_date($l['from_date']) ?></td>
                            <td><?= fmt_date($l['to_date']) ?></td>
                            <td><?= e($l['days']) ?></td>
                            <td><?= status_badge($l['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($leaves)): ?><tr><td colspan="5" class="text-center text-muted py-4">No leave applications yet.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
