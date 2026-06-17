<?php /** @var array $booking */ /** @var array $payments */ /** @var float $collected */ /** @var float $pending */ ?>
<div class="mb-3"><a href="<?= url('/bookings') ?>" class="btn btn-sm btn-light"><i class="bi bi-arrow-left me-1"></i> Back</a></div>
<div class="row g-3">
    <div class="col-lg-5">
        <div class="card mb-3"><div class="card-body">
            <div class="d-flex justify-content-between"><h5 class="text-maroon"><?= e($booking['booking_code']) ?></h5><?= status_badge($booking['status']) ?></div>
            <div class="small mt-2">
                <?php foreach (['Customer' => $booking['customer_name'], 'Mobile' => $booking['customer_mobile'], 'Property' => $booking['project_name'] ?? '—', 'Agent' => $booking['agent_name'] ?? '—', 'Booking Date' => fmt_date($booking['booking_date']), 'Agreement' => $booking['agreement_status']] as $k => $v): ?>
                    <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted"><?= $k ?></span><span class="fw-semibold"><?= e($v) ?></span></div>
                <?php endforeach; ?>
            </div>
            <div class="row text-center mt-3">
                <div class="col"><div class="text-muted small">Deal Value</div><div class="fw-bold"><?= money($booking['total_amount']) ?></div></div>
                <div class="col"><div class="text-muted small">Collected</div><div class="fw-bold text-success"><?= money($collected) ?></div></div>
                <div class="col"><div class="text-muted small">Pending</div><div class="fw-bold text-danger"><?= money($pending) ?></div></div>
            </div>
            <?php if (can('bookings.edit')): ?>
            <form method="post" action="<?= url('/bookings/' . $booking['id']) ?>" class="mt-3 d-flex gap-2">
                <?= csrf_field() ?>
                <select name="status" class="form-select form-select-sm"><?php foreach (['Pending', 'Confirmed', 'Completed', 'Cancelled'] as $s): ?><option <?= $booking['status'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select>
                <select name="agreement_status" class="form-select form-select-sm"><?php foreach (['Pending', 'Drafted', 'Signed'] as $s): ?><option <?= $booking['agreement_status'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select>
                <button class="btn btn-sm btn-maroon">Save</button>
            </form>
            <?php endif; ?>
        </div></div>
    </div>
    <div class="col-lg-7">
        <?php if (can('bookings.payments')): ?>
        <div class="card mb-3"><div class="card-header"><i class="bi bi-cash me-2 text-maroon"></i>Record Payment</div><div class="card-body">
            <form method="post" action="<?= url('/bookings/' . $booking['id'] . '/payment') ?>" class="row g-2 align-items-end">
                <?= csrf_field() ?>
                <div class="col-md-3"><label class="form-label">Amount</label><input type="number" step="0.01" name="amount" class="form-control" required></div>
                <div class="col-md-3"><label class="form-label">Date</label><input type="date" name="payment_date" class="form-control" value="<?= today() ?>"></div>
                <div class="col-md-3"><label class="form-label">Mode</label><select name="mode" class="form-select"><option>Bank Transfer</option><option>Cash</option><option>Cheque</option><option>UPI</option><option>Card</option></select></div>
                <div class="col-md-3"><button class="btn btn-maroon w-100">Add</button></div>
            </form>
        </div></div>
        <?php endif; ?>
        <div class="card"><div class="card-header"><i class="bi bi-receipt me-2 text-maroon"></i>Payment History</div><div class="card-body p-0">
            <table class="table table-sm mb-0">
                <thead><tr><th>Date</th><th>Amount</th><th>Mode</th><th>Reference</th></tr></thead>
                <tbody>
                <?php foreach ($payments as $p): ?><tr><td><?= fmt_date($p['payment_date']) ?></td><td class="fw-semibold"><?= money($p['amount']) ?></td><td><?= e($p['mode']) ?></td><td class="small"><?= e($p['reference'] ?? '—') ?></td></tr><?php endforeach; ?>
                <?php if (empty($payments)): ?><tr><td colspan="4" class="text-center text-muted py-3">No payments recorded.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div></div>
    </div>
</div>
