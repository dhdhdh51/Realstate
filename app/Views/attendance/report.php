<?php /** @var array $rows */ /** @var int $month */ /** @var int $year */ ?>
<form method="get" class="card mb-3"><div class="card-body d-flex flex-wrap gap-2 align-items-end">
    <div><label class="form-label">Month</label>
        <select name="month" class="form-select">
            <?php for ($m = 1; $m <= 12; $m++): ?><option value="<?= $m ?>" <?= $m == $month ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $m, 1)) ?></option><?php endfor; ?>
        </select>
    </div>
    <div><label class="form-label">Year</label>
        <select name="year" class="form-select">
            <?php for ($y = (int) date('Y'); $y >= (int) date('Y') - 3; $y--): ?><option <?= $y == $year ? 'selected' : '' ?>><?= $y ?></option><?php endfor; ?>
        </select>
    </div>
    <button class="btn btn-maroon"><i class="bi bi-search me-1"></i> View</button>
</div></form>

<div class="card">
    <div class="card-header"><i class="bi bi-file-earmark-bar-graph me-2 text-maroon"></i>Monthly Attendance — <?= date('F Y', mktime(0, 0, 0, $month, 1, $year)) ?></div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead><tr><th>Employee</th><th>Present</th><th>Late</th><th>Half</th><th>Absent</th><th>Leave</th><th>Off</th><th>Paid Days</th><th>OT Hrs</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="fw-semibold"><?= e($r['full_name']) ?><div class="small text-muted"><?= e($r['employee_code']) ?></div></td>
                    <td><?= (int) $r['present'] ?></td>
                    <td><?= (int) $r['late'] ?></td>
                    <td><?= (int) $r['half_day'] ?></td>
                    <td class="text-danger"><?= (int) $r['absent'] ?></td>
                    <td><?= (int) $r['leave'] ?></td>
                    <td><?= (int) $r['weekly_off'] ?></td>
                    <td class="fw-bold text-maroon"><?= e($r['paid_days']) ?></td>
                    <td><?= e($r['overtime_hours']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
