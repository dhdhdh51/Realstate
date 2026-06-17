<?php /** @var array $payrolls */ /** @var array|null $employee */ ?>
<div class="card"><div class="card-header"><i class="bi bi-receipt me-2 text-maroon"></i>My Salary Slips</div>
<div class="card-body p-0">
    <table class="table table-hover mb-0">
        <thead><tr><th>Month</th><th>Paid Days</th><th>Gross</th><th>Net Salary</th><th>Status</th><th class="text-end">Download</th></tr></thead>
        <tbody>
        <?php foreach ($payrolls as $p): ?>
            <tr>
                <td class="fw-semibold"><?= date('F Y', mktime(0, 0, 0, (int) $p['month'], 1, (int) $p['year'])) ?></td>
                <td><?= e($p['paid_days']) ?>/<?= e($p['total_days']) ?></td>
                <td><?= money($p['gross_earnings']) ?></td>
                <td class="fw-bold text-maroon"><?= money($p['net_salary']) ?></td>
                <td><?= status_badge($p['status']) ?></td>
                <td class="text-end">
                    <a href="<?= url('/payroll/' . $p['id'] . '/slip') ?>" target="_blank" class="btn btn-sm btn-light"><i class="bi bi-printer me-1"></i> Print</a>
                    <a href="<?= url('/payroll/' . $p['id'] . '/slip?format=pdf') ?>" class="btn btn-sm btn-maroon"><i class="bi bi-file-earmark-pdf me-1"></i> PDF</a>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($payrolls)): ?><tr><td colspan="6"><div class="empty-state"><i class="bi bi-receipt ei"></i><p>No salary slips available yet.</p></div></td></tr><?php endif; ?>
        </tbody>
    </table>
</div></div>
