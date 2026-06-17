<?php
/** @var array $payroll */ /** @var array $earnings */ /** @var array $deductions */ /** @var array $brand */ /** @var string $verifyCode */
$monthName = date('F Y', mktime(0, 0, 0, (int) $payroll['month'], 1, (int) $payroll['year']));
$verifyUrl = url('/payroll/' . $payroll['id'] . '/slip');
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Salary Slip · <?= e($payroll['full_name']) ?> · <?= e($monthName) ?></title>
<style>
    :root { --maroon: <?= e($brand['primary_color']) ?>; --gold: <?= e($brand['accent_color']) ?>; }
    * { box-sizing: border-box; }
    body { font-family: 'Segoe UI', Arial, sans-serif; background:#eee; margin:0; color:#222; font-size:13px; }
    .sheet { width:780px; margin:20px auto; background:#fff; padding:0; box-shadow:0 2px 12px rgba(0,0,0,.15); }
    .head { background:var(--maroon); color:#fff; padding:22px 30px; display:flex; justify-content:space-between; align-items:center; }
    .head h1 { margin:0; font-size:22px; }
    .head .addr { font-size:11px; opacity:.85; margin-top:4px; max-width:380px; }
    .head .right { text-align:right; }
    .head .right .lbl { color:var(--gold); font-weight:bold; font-size:16px; letter-spacing:1px; }
    .meta { padding:6px 30px; font-size:10.5px; color:#777; border-bottom:1px solid #eee; display:flex; gap:18px; }
    .body { padding:22px 30px; }
    .grid { display:grid; grid-template-columns:1fr 1fr; gap:6px 30px; margin-bottom:18px; }
    .grid .row { display:flex; justify-content:space-between; border-bottom:1px dashed #e3e3e3; padding:4px 0; }
    .grid .row span:first-child { color:#888; }
    .grid .row span:last-child { font-weight:600; }
    table { width:100%; border-collapse:collapse; }
    table th { background:#faf4f4; color:var(--maroon); text-align:left; padding:8px 10px; font-size:11px; text-transform:uppercase; }
    table td { padding:7px 10px; border-bottom:1px solid #f0f0f0; }
    table td.amt { text-align:right; }
    .totals td { font-weight:bold; border-top:2px solid #ddd; }
    .net { background:var(--maroon); color:#fff; display:flex; justify-content:space-between; align-items:center; padding:14px 20px; border-radius:6px; margin-top:18px; }
    .net .amt { font-size:22px; color:var(--gold); font-weight:bold; }
    .words { font-size:11.5px; margin-top:8px; font-style:italic; color:#555; }
    .foot { display:flex; justify-content:space-between; align-items:flex-end; margin-top:30px; }
    .qr img { width:96px; height:96px; }
    .sign { text-align:center; }
    .sign img { max-height:46px; }
    .sign .line { border-top:1px solid #333; width:170px; margin-top:6px; padding-top:4px; font-size:11px; }
    .disclaimer { font-size:9.5px; color:#999; border-top:1px solid #eee; margin-top:16px; padding-top:8px; text-align:center; }
    .toolbar { width:780px; margin:14px auto 0; display:flex; gap:8px; }
    .btn { background:var(--maroon); color:#fff; border:none; padding:9px 16px; border-radius:6px; cursor:pointer; text-decoration:none; font-size:13px; }
    .btn.alt { background:#fff; color:var(--maroon); border:1px solid var(--maroon); }
    @media print { body { background:#fff; } .toolbar { display:none; } .sheet { box-shadow:none; margin:0; width:100%; } }
</style>
</head><body>
<div class="toolbar">
    <button class="btn" onclick="window.print()">🖨 Print / Save as PDF</button>
    <a class="btn alt" href="<?= url('/payroll/' . $payroll['id'] . '/slip?format=pdf') ?>">Download PDF</a>
    <a class="btn alt" href="<?= url('/payroll') ?>">Back</a>
</div>
<div class="sheet">
    <div class="head">
        <div>
            <?php if (!empty($brand['salary_slip_logo'])): ?><img src="<?= e(uploaded($brand['salary_slip_logo'])) ?>" style="max-height:46px;margin-bottom:6px"><?php endif; ?>
            <h1><?= e($brand['company_name']) ?></h1>
            <div class="addr"><?= e($brand['company_address']) ?></div>
        </div>
        <div class="right">
            <div class="lbl">SALARY SLIP</div>
            <div style="font-size:13px;margin-top:4px"><?= e($monthName) ?></div>
        </div>
    </div>
    <div class="meta">
        <span>GST: <?= e($brand['gst_number'] ?: '—') ?></span>
        <span>RERA: <?= e($brand['rera_number'] ?: '—') ?></span>
        <span><?= e($brand['company_phone']) ?></span>
        <span><?= e($brand['company_email']) ?></span>
    </div>
    <div class="body">
        <div class="grid">
            <div class="row"><span>Employee Name</span><span><?= e($payroll['full_name']) ?></span></div>
            <div class="row"><span>Employee Code</span><span><?= e($payroll['employee_code']) ?></span></div>
            <div class="row"><span>Designation</span><span><?= e($payroll['designation'] ?? '—') ?></span></div>
            <div class="row"><span>Department</span><span><?= e($payroll['department_name'] ?? '—') ?></span></div>
            <div class="row"><span>PAN</span><span><?= e($payroll['pan'] ?? '—') ?></span></div>
            <div class="row"><span>Bank A/C</span><span><?= e($payroll['bank_account_number'] ?? '—') ?></span></div>
            <div class="row"><span>Paid Days</span><span><?= e($payroll['paid_days']) ?> / <?= e($payroll['total_days']) ?></span></div>
            <div class="row"><span>LOP / Absent</span><span><?= e($payroll['absent_days']) ?></span></div>
        </div>

        <table>
            <thead><tr><th style="width:50%">Earnings</th><th class="amt">Amount</th><th style="width:50%">Deductions</th><th class="amt">Amount</th></tr></thead>
            <tbody>
            <?php
            $eKeys = array_keys($earnings);
            $dKeys = array_keys($deductions);
            $max = max(count($eKeys), count($dKeys));
            for ($i = 0; $i < $max; $i++): ?>
                <tr>
                    <td><?= isset($eKeys[$i]) ? e($eKeys[$i]) : '' ?></td>
                    <td class="amt"><?= isset($eKeys[$i]) ? money($earnings[$eKeys[$i]]) : '' ?></td>
                    <td><?= isset($dKeys[$i]) ? e($dKeys[$i]) : '' ?></td>
                    <td class="amt"><?= isset($dKeys[$i]) ? money($deductions[$dKeys[$i]]) : '' ?></td>
                </tr>
            <?php endfor; ?>
            <tr class="totals"><td>Gross Earnings</td><td class="amt"><?= money($payroll['gross_earnings']) ?></td><td>Total Deductions</td><td class="amt"><?= money($payroll['total_deductions']) ?></td></tr>
            </tbody>
        </table>

        <div class="net"><span>NET SALARY</span><span class="amt"><?= money($payroll['net_salary']) ?></span></div>
        <div class="words">Amount in words: <?= e(str_money_words((float) $payroll['net_salary'])) ?></div>

        <div class="foot">
            <div class="qr">
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=96x96&data=<?= rawurlencode($verifyUrl . '|' . $verifyCode) ?>" alt="QR"
                     onerror="this.style.display='none'">
                <div style="font-size:9px;color:#888">Verify: <?= e($verifyCode) ?></div>
            </div>
            <div class="sign">
                <?php if (!empty($brand['authorized_signature'])): ?><img src="<?= e(uploaded($brand['authorized_signature'])) ?>"><?php endif; ?>
                <div class="line">Authorised Signatory</div>
            </div>
        </div>
        <div class="disclaimer"><?= e($brand['salary_slip_footer']) ?></div>
    </div>
</div>
</body></html>
