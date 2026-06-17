<?php
/** @var array|null $lead */ /** @var array $agents */ /** @var array $sources */
$isEdit = $lead !== null;
$action = $isEdit ? url('/leads/' . $lead['id']) : url('/leads');
$val = fn (string $k) => e($lead[$k] ?? old($k));
$types = ['Apartment', 'Villa', 'Plot', 'Commercial', 'Office', 'Penthouse', 'Row House'];
?>
<div class="mb-3"><a href="<?= url('/leads') ?>" class="btn btn-sm btn-light"><i class="bi bi-arrow-left me-1"></i> Back</a></div>
<form method="post" action="<?= $action ?>">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card"><div class="card-header"><i class="bi bi-person me-2 text-maroon"></i>Lead Details</div><div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label required">Name</label><input name="name" class="form-control" value="<?= $val('name') ?>" required></div>
                    <div class="col-md-3"><label class="form-label required">Mobile</label><input name="mobile" class="form-control" value="<?= $val('mobile') ?>" required></div>
                    <div class="col-md-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= $val('email') ?>"></div>
                    <div class="col-md-4"><label class="form-label">Budget</label><input type="number" step="0.01" name="budget" class="form-control" value="<?= $val('budget') ?>"></div>
                    <div class="col-md-4"><label class="form-label">Preferred Location</label><input name="preferred_location" class="form-control" value="<?= $val('preferred_location') ?>"></div>
                    <div class="col-md-4"><label class="form-label">Property Type</label><select name="property_type" class="form-select"><option value="">—</option><?php foreach ($types as $t): ?><option <?= ($lead['property_type'] ?? '') === $t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div>
                    <div class="col-12"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="3"><?= $val('notes') ?></textarea></div>
                </div>
            </div></div>
        </div>
        <div class="col-lg-4">
            <div class="card"><div class="card-header"><i class="bi bi-sliders me-2 text-maroon"></i>Assignment</div><div class="card-body">
                <div class="mb-2"><label class="form-label">Source</label><select name="source" class="form-select"><?php foreach ($sources as $s): ?><option <?= ($lead['source'] ?? 'Manual') === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></div>
                <?php if (can('leads.assign')): ?>
                <div class="mb-2"><label class="form-label">Assign To</label><select name="assigned_to" class="form-select"><option value="">Unassigned</option><?php foreach ($agents as $a): ?><option value="<?= $a['id'] ?>" <?= ($lead['assigned_to'] ?? '') == $a['id'] ? 'selected' : '' ?>><?= e($a['full_name']) ?></option><?php endforeach; ?></select></div>
                <?php endif; ?>
                <div class="mb-2"><label class="form-label">Next Follow-Up</label><input type="date" name="next_followup_date" class="form-control" value="<?= $val('next_followup_date') ?>"></div>
                <button class="btn btn-maroon w-100 mt-2"><i class="bi bi-save me-1"></i> <?= $isEdit ? 'Update Lead' : 'Create Lead' ?></button>
            </div></div>
        </div>
    </div>
</form>
