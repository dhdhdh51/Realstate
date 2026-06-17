<?php /** @var array $employees */ /** @var array $departments */ ?>
<div class="mb-3"><a href="<?= url('/targets') ?>" class="btn btn-sm btn-light"><i class="bi bi-arrow-left me-1"></i> Back</a></div>
<div class="row justify-content-center"><div class="col-lg-7">
    <div class="card"><div class="card-header"><i class="bi bi-bullseye me-2 text-maroon"></i>Assign New Target</div><div class="card-body">
        <form method="post" action="<?= url('/targets') ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label required">Employee</label><select name="employee_id" class="form-select" required><option value="">Select…</option><?php foreach ($employees as $e): ?><option value="<?= $e['id'] ?>"><?= e($e['full_name']) ?></option><?php endforeach; ?></select></div>
                <div class="col-md-3"><label class="form-label">Period</label><select name="period_type" class="form-select"><?php foreach (['Daily', 'Weekly', 'Monthly', 'Quarterly', 'Yearly', 'Custom'] as $p): ?><option <?= $p === 'Monthly' ? 'selected' : '' ?>><?= $p ?></option><?php endforeach; ?></select></div>
                <div class="col-md-3"><label class="form-label">Category</label><select name="category" class="form-select"><?php foreach (['Calls', 'Follow-Ups', 'Meetings', 'Site Visits', 'Bookings', 'Revenue', 'Collections'] as $c): ?><option <?= $c === 'Revenue' ? 'selected' : '' ?>><?= $c ?></option><?php endforeach; ?></select></div>
                <div class="col-md-6"><label class="form-label required">Target Value</label><input type="number" step="0.01" name="target_value" class="form-control" required></div>
                <div class="col-md-6"><label class="form-label">Current Achieved (optional)</label><input type="number" step="0.01" name="achieved_value" class="form-control" value="0"></div>
                <div class="col-md-6"><label class="form-label">Start Date</label><input type="date" name="start_date" class="form-control" value="<?= date('Y-m-01') ?>"></div>
                <div class="col-md-6"><label class="form-label">End Date</label><input type="date" name="end_date" class="form-control" value="<?= date('Y-m-t') ?>"></div>
                <div class="col-12"><label class="form-label">Notes</label><textarea name="notes" class="form-control"></textarea></div>
            </div>
            <button class="btn btn-maroon w-100 mt-3"><i class="bi bi-check2-circle me-1"></i> Assign Target</button>
        </form>
    </div></div>
</div></div>
