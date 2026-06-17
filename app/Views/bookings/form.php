<?php /** @var array $leads */ /** @var array $properties */ /** @var array $agents */ ?>
<div class="mb-3"><a href="<?= url('/bookings') ?>" class="btn btn-sm btn-light"><i class="bi bi-arrow-left me-1"></i> Back</a></div>
<div class="row justify-content-center"><div class="col-lg-8">
    <div class="card"><div class="card-header"><i class="bi bi-journal-check me-2 text-maroon"></i>Create Booking</div><div class="card-body">
        <form method="post" action="<?= url('/bookings') ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">From Lead</label><select name="lead_id" class="form-select" onchange="var o=this.options[this.selectedIndex];if(o.dataset.name)document.querySelector('[name=customer_name]').value=o.dataset.name"><option value="">—</option><?php foreach ($leads as $l): ?><option value="<?= $l['id'] ?>" data-name="<?= e($l['name']) ?>"><?= e($l['name']) ?></option><?php endforeach; ?></select></div>
                <div class="col-md-6"><label class="form-label required">Customer Name</label><input name="customer_name" class="form-control" required></div>
                <div class="col-md-6"><label class="form-label">Customer Mobile</label><input name="customer_mobile" class="form-control"></div>
                <div class="col-md-6"><label class="form-label required">Property</label><select name="property_id" class="form-select" required><option value="">Select…</option><?php foreach ($properties as $p): ?><option value="<?= $p['id'] ?>"><?= e($p['project_name']) ?> (<?= money($p['price']) ?>)</option><?php endforeach; ?></select></div>
                <div class="col-md-6"><label class="form-label">Agent</label><select name="agent_id" class="form-select"><option value="">—</option><?php foreach ($agents as $a): ?><option value="<?= $a['id'] ?>"><?= e($a['full_name']) ?></option><?php endforeach; ?></select></div>
                <div class="col-md-6"><label class="form-label">Booking Date</label><input type="date" name="booking_date" class="form-control" value="<?= today() ?>"></div>
                <div class="col-md-6"><label class="form-label required">Total Deal Value</label><input type="number" step="0.01" name="total_amount" class="form-control" required></div>
                <div class="col-md-6"><label class="form-label">Booking Amount (paid now)</label><input type="number" step="0.01" name="booking_amount" class="form-control"></div>
                <div class="col-12"><label class="form-label">Payment Schedule</label><textarea name="payment_schedule" class="form-control" placeholder="e.g. 10% on booking, 40% on agreement, 50% on possession"></textarea></div>
            </div>
            <button class="btn btn-maroon w-100 mt-3"><i class="bi bi-check2-circle me-1"></i> Create Booking</button>
        </form>
    </div></div>
</div></div>
