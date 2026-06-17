<?php /** @var array $commissions */ /** @var array $employees */ /** @var array $bookings */ /** @var array $totals */ /** @var bool $canManage */ ?>
<div class="row g-3 mb-1">
    <div class="col-md-4"><div class="card stat-card accent"><div class="card-body"><div class="stat-label">Pending</div><div class="stat-value" style="font-size:20px"><?= money($totals['pending'] ?? 0) ?></div></div></div></div>
    <div class="col-md-4"><div class="card stat-card accent"><div class="card-body"><div class="stat-label">Approved</div><div class="stat-value" style="font-size:20px"><?= money($totals['approved'] ?? 0) ?></div></div></div></div>
    <div class="col-md-4"><div class="card stat-card accent"><div class="card-body"><div class="stat-label">Paid</div><div class="stat-value" style="font-size:20px"><?= money($totals['paid'] ?? 0) ?></div></div></div></div>
</div>

<?php if ($canManage): ?>
<div class="d-flex justify-content-end mb-2 mt-1"><button class="btn btn-maroon" data-bs-toggle="modal" data-bs-target="#addComm"><i class="bi bi-plus-lg me-1"></i> Add Commission</button></div>
<?php endif; ?>

<div class="card"><div class="card-body p-0">
    <table class="table table-hover mb-0">
        <thead><tr><th>Employee</th><th>Booking</th><th>Type</th><th>Amount</th><th>Status</th><?php if ($canManage): ?><th class="text-end">Action</th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($commissions as $c): ?>
            <tr>
                <td class="fw-semibold"><?= e($c['full_name']) ?></td>
                <td class="small"><?= e($c['booking_code'] ?? '—') ?></td>
                <td><span class="badge badge-soft badge-secondary"><?= e($c['type']) ?></span></td>
                <td class="fw-semibold"><?= money($c['amount']) ?></td>
                <td><?= status_badge($c['status']) ?></td>
                <?php if ($canManage): ?>
                <td class="text-end">
                    <?php if ($c['status'] !== 'Paid'): ?>
                    <form method="post" action="<?= url('/commissions/' . $c['id'] . '/status') ?>" class="d-inline">
                        <?= csrf_field() ?>
                        <select name="status" class="form-select form-select-sm d-inline-block" style="width:auto" onchange="this.form.submit()">
                            <?php foreach (['Pending', 'Approved', 'Paid'] as $s): ?><option <?= $c['status'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
                        </select>
                    </form>
                    <?php endif; ?>
                </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($commissions)): ?><tr><td colspan="6"><div class="empty-state"><i class="bi bi-cash-coin ei"></i><p>No commissions.</p></div></td></tr><?php endif; ?>
        </tbody>
    </table>
</div></div>

<?php if ($canManage): ?>
<div class="modal fade" id="addComm" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <form method="post" action="<?= url('/commissions') ?>">
        <?= csrf_field() ?>
        <div class="modal-header"><h5 class="modal-title">Add Commission</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="mb-2"><label class="form-label required">Employee</label><select name="employee_id" class="form-select" required><?php foreach ($employees as $e): ?><option value="<?= $e['id'] ?>"><?= e($e['full_name']) ?></option><?php endforeach; ?></select></div>
            <div class="mb-2"><label class="form-label">Booking</label><select name="booking_id" class="form-select"><option value="">—</option><?php foreach ($bookings as $b): ?><option value="<?= $b['id'] ?>"><?= e($b['booking_code']) ?></option><?php endforeach; ?></select></div>
            <div class="row g-2">
                <div class="col-6"><label class="form-label">Type</label><select name="type" class="form-select"><?php foreach (['Agent', 'Manager', 'Project', 'Booking'] as $t): ?><option><?= $t ?></option><?php endforeach; ?></select></div>
                <div class="col-6"><label class="form-label">Amount</label><input type="number" step="0.01" name="amount" class="form-control" required></div>
            </div>
            <div class="mt-2"><label class="form-label">Notes</label><input name="notes" class="form-control"></div>
        </div>
        <div class="modal-footer"><button class="btn btn-maroon">Add</button></div>
    </form>
</div></div></div>
<?php endif; ?>
