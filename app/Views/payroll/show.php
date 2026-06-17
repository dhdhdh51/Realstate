<?php /** @var array $payroll */ /** @var array $earnings */ /** @var array $deductions */ ?>
<div class="d-flex justify-content-between mb-3">
    <a href="<?= url('/payroll') ?>" class="btn btn-sm btn-light"><i class="bi bi-arrow-left me-1"></i> Back</a>
    <div>
        <a href="<?= url('/payroll/' . $payroll['id'] . '/slip') ?>" target="_blank" class="btn btn-sm btn-outline-maroon"><i class="bi bi-printer me-1"></i> Print Slip</a>
        <a href="<?= url('/payroll/' . $payroll['id'] . '/slip?format=pdf') ?>" class="btn btn-sm btn-maroon"><i class="bi bi-file-earmark-pdf me-1"></i> Download PDF</a>
    </div>
</div>
<div class="row g-3">
    <div class="col-lg-4"><div class="card"><div class="card-body">
        <h5 class="text-maroon"><?= e($payroll['full_name']) ?></h5>
        <div class="text-muted small"><?= e($payroll['employee_code']) ?> · <?= e($payroll['department_name'] ?? '') ?></div>
        <?= status_badge($payroll['status']) ?>
        <hr>
        <div class="small">
            <?php foreach (['Period' => date('F Y', mktime(0,0,0,(int)$payroll['month'],1,(int)$payroll['year'])), 'Paid Days' => $payroll['paid_days'] . ' / ' . $payroll['total_days'], 'Present' => $payroll['present_days'], 'Absent' => $payroll['absent_days'], 'Leave' => $payroll['leave_days'], 'Half Days' => $payroll['half_days'], 'Overtime Hrs' => $payroll['overtime_hours']] as $k => $v): ?>
                <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted"><?= $k ?></span><span class="fw-semibold"><?= e($v) ?></span></div>
            <?php endforeach; ?>
        </div>
    </div></div></div>
    <div class="col-lg-8"><div class="card"><div class="card-body">
        <div class="row">
            <div class="col-6">
                <h6 class="text-maroon">Earnings</h6>
                <?php foreach ($earnings as $k => $v): ?><div class="d-flex justify-content-between py-1 border-bottom"><span><?= e($k) ?></span><span><?= money($v) ?></span></div><?php endforeach; ?>
                <div class="d-flex justify-content-between py-1 fw-bold"><span>Gross</span><span><?= money($payroll['gross_earnings']) ?></span></div>
            </div>
            <div class="col-6">
                <h6 class="text-maroon">Deductions</h6>
                <?php foreach ($deductions as $k => $v): ?><div class="d-flex justify-content-between py-1 border-bottom"><span><?= e($k) ?></span><span><?= money($v) ?></span></div><?php endforeach; ?>
                <div class="d-flex justify-content-between py-1 fw-bold"><span>Total</span><span><?= money($payroll['total_deductions']) ?></span></div>
            </div>
        </div>
        <div class="bg-maroon rounded mt-3 p-3 d-flex justify-content-between align-items-center">
            <span class="fw-bold">NET SALARY</span><span class="fs-4 fw-bold text-gold"><?= money($payroll['net_salary']) ?></span>
        </div>
        <p class="small text-muted mt-2">In words: <?= e(str_money_words((float) $payroll['net_salary'])) ?></p>

        <?php if ($canApprove || $canUnlock): ?>
        <hr>
        <div class="d-flex gap-2">
            <?php if ($canApprove && $payroll['status'] === 'Draft'): ?><form method="post" action="<?= url('/payroll/' . $payroll['id'] . '/approve') ?>"><?= csrf_field() ?><button class="btn btn-sm btn-maroon"><i class="bi bi-check-lg me-1"></i> Approve</button></form><?php endif; ?>
            <?php if ($canApprove && $payroll['status'] === 'Approved'): ?><form method="post" action="<?= url('/payroll/' . $payroll['id'] . '/lock') ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-maroon"><i class="bi bi-lock me-1"></i> Lock</button></form><?php endif; ?>
            <?php if ($canUnlock && $payroll['is_locked']): ?>
                <form method="post" action="<?= url('/payroll/' . $payroll['id'] . '/unlock') ?>" class="d-flex gap-2"><?= csrf_field() ?><input name="reason" class="form-control form-control-sm" placeholder="Unlock reason" required><button class="btn btn-sm btn-outline-danger"><i class="bi bi-unlock me-1"></i> Unlock</button></form>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div></div></div>
</div>
