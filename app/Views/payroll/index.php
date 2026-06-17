<?php /** @var array $payrolls */ /** @var int $month */ /** @var int $year */ /** @var array $totals */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-end mb-3 gap-2">
    <form method="get" class="d-flex gap-2 align-items-end">
        <div><label class="form-label">Month</label><select name="month" class="form-select"><?php for ($m = 1; $m <= 12; $m++): ?><option value="<?= $m ?>" <?= $m == $month ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $m, 1)) ?></option><?php endfor; ?></select></div>
        <div><label class="form-label">Year</label><select name="year" class="form-select"><?php for ($y = (int) date('Y'); $y >= (int) date('Y') - 3; $y--): ?><option <?= $y == $year ? 'selected' : '' ?>><?= $y ?></option><?php endfor; ?></select></div>
        <button class="btn btn-outline-maroon"><i class="bi bi-search me-1"></i> View</button>
    </form>
    <?php if ($canProcess): ?>
        <form method="post" action="<?= url('/payroll/process') ?>" data-confirm="Process payroll for <?= date('F Y', mktime(0,0,0,$month,1,$year)) ?>? Locked payslips are preserved.">
            <?= csrf_field() ?>
            <input type="hidden" name="month" value="<?= $month ?>"><input type="hidden" name="year" value="<?= $year ?>">
            <button class="btn btn-maroon"><i class="bi bi-gear me-1"></i> Process Payroll</button>
        </form>
    <?php endif; ?>
</div>

<div class="row g-3 mb-1">
    <div class="col-md-4"><div class="card stat-card accent"><div class="card-body"><div class="stat-label">Total Gross</div><div class="stat-value" style="font-size:20px"><?= money($totals['gross']) ?></div></div></div></div>
    <div class="col-md-4"><div class="card stat-card accent"><div class="card-body"><div class="stat-label">Total Deductions</div><div class="stat-value" style="font-size:20px"><?= money($totals['deductions']) ?></div></div></div></div>
    <div class="col-md-4"><div class="card stat-card accent"><div class="card-body"><div class="stat-label">Total Net Payout</div><div class="stat-value" style="font-size:20px"><?= money($totals['net']) ?></div></div></div></div>
</div>

<div class="card mt-1"><div class="card-body p-0">
    <table class="table table-hover mb-0">
        <thead><tr><th>Employee</th><th>Paid Days</th><th>Gross</th><th>Deductions</th><th>Net</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($payrolls as $p): ?>
            <tr>
                <td class="fw-semibold"><?= e($p['full_name']) ?><div class="small text-muted"><?= e($p['employee_code']) ?> · <?= e($p['department_name'] ?? '') ?></div></td>
                <td><?= e($p['paid_days']) ?>/<?= e($p['total_days']) ?></td>
                <td><?= money($p['gross_earnings']) ?></td>
                <td><?= money($p['total_deductions']) ?></td>
                <td class="fw-bold text-maroon"><?= money($p['net_salary']) ?></td>
                <td><?= status_badge($p['status']) ?> <?= $p['is_locked'] ? '<i class="bi bi-lock-fill text-muted"></i>' : '' ?></td>
                <td class="text-end" style="min-width:200px">
                    <a href="<?= url('/payroll/' . $p['id']) ?>" class="btn btn-sm btn-light"><i class="bi bi-eye"></i></a>
                    <a href="<?= url('/payroll/' . $p['id'] . '/slip') ?>" target="_blank" class="btn btn-sm btn-light"><i class="bi bi-file-earmark-text"></i></a>
                    <a href="<?= url('/payroll/' . $p['id'] . '/slip?format=pdf') ?>" class="btn btn-sm btn-light"><i class="bi bi-file-earmark-pdf"></i></a>
                    <?php if ($canApprove && $p['status'] === 'Draft'): ?>
                        <form method="post" action="<?= url('/payroll/' . $p['id'] . '/approve') ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-sm btn-maroon"><i class="bi bi-check-lg"></i></button></form>
                    <?php elseif ($canApprove && $p['status'] === 'Approved'): ?>
                        <form method="post" action="<?= url('/payroll/' . $p['id'] . '/lock') ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-sm btn-outline-maroon"><i class="bi bi-lock"></i></button></form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($payrolls)): ?><tr><td colspan="7"><div class="empty-state"><i class="bi bi-wallet2 ei"></i><p>No payroll for this period. Click "Process Payroll" to generate.</p></div></td></tr><?php endif; ?>
        </tbody>
    </table>
</div></div>
