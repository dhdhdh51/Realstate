<?php /** @var array $leads */ /** @var array $properties */ /** @var array $agents */ ?>
<div class="mb-3"><a href="<?= url('/site-visits') ?>" class="btn btn-sm btn-light"><i class="bi bi-arrow-left me-1"></i> Back</a></div>
<div class="row justify-content-center"><div class="col-lg-7">
    <div class="card"><div class="card-header"><i class="bi bi-geo-alt me-2 text-maroon"></i>Schedule Site Visit</div><div class="card-body">
        <form method="post" action="<?= url('/site-visits') ?>">
            <?= csrf_field() ?>
            <div class="mb-2"><label class="form-label required">Lead</label><select name="lead_id" class="form-select" required><option value="">Select lead…</option><?php foreach ($leads as $l): ?><option value="<?= $l['id'] ?>"><?= e($l['name']) ?> (<?= e($l['mobile']) ?>)</option><?php endforeach; ?></select></div>
            <div class="mb-2"><label class="form-label">Property</label><select name="property_id" class="form-select"><option value="">Select property…</option><?php foreach ($properties as $p): ?><option value="<?= $p['id'] ?>"><?= e($p['project_name']) ?></option><?php endforeach; ?></select></div>
            <div class="mb-2"><label class="form-label">Agent</label><select name="agent_id" class="form-select"><option value="">Assign agent…</option><?php foreach ($agents as $a): ?><option value="<?= $a['id'] ?>"><?= e($a['full_name']) ?></option><?php endforeach; ?></select></div>
            <div class="mb-2"><label class="form-label required">Date & Time</label><input type="datetime-local" name="scheduled_at" class="form-control" required></div>
            <div class="mb-2"><label class="form-label">Notes</label><textarea name="notes" class="form-control"></textarea></div>
            <button class="btn btn-maroon w-100 mt-2"><i class="bi bi-calendar-check me-1"></i> Schedule Visit</button>
        </form>
    </div></div>
</div></div>
