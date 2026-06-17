<?php
/** @var array $lead */ /** @var array $timeline */ /** @var array $matches */
/** @var array $stages */ /** @var array $agents */ /** @var array $templates */ /** @var bool $canAssign */
$waText = rawurlencode('Hello ' . $lead['name'] . ', ');
?>
<div class="d-flex justify-content-between mb-3">
    <a href="<?= url('/leads') ?>" class="btn btn-sm btn-light"><i class="bi bi-arrow-left me-1"></i> Back</a>
    <div>
        <?php if ($lead['mobile']): ?><a href="https://wa.me/91<?= preg_replace('/\D/', '', $lead['mobile']) ?>?text=<?= $waText ?>" target="_blank" class="btn btn-sm btn-success"><i class="bi bi-whatsapp me-1"></i> WhatsApp</a><?php endif; ?>
        <?php if ($lead['mobile']): ?><a href="tel:<?= e($lead['mobile']) ?>" class="btn btn-sm btn-outline-maroon"><i class="bi bi-telephone me-1"></i> Call</a><?php endif; ?>
        <?php if (can('leads.edit')): ?><a href="<?= url('/leads/' . $lead['id'] . '/edit') ?>" class="btn btn-sm btn-maroon"><i class="bi bi-pencil me-1"></i> Edit</a><?php endif; ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card mb-3"><div class="card-body">
            <h5 class="text-maroon mb-0"><?= e($lead['name']) ?></h5>
            <div class="text-muted small mb-2"><?= e($lead['lead_code']) ?></div>
            <?= status_badge($lead['status']) ?>
            <hr>
            <div class="small">
                <?php foreach (['Mobile' => $lead['mobile'], 'Email' => $lead['email'] ?: '—', 'Budget' => $lead['budget'] ? money($lead['budget']) : '—', 'Location' => $lead['preferred_location'] ?: '—', 'Type' => $lead['property_type'] ?: '—', 'Source' => $lead['source'], 'Agent' => $lead['agent_name'] ?? 'Unassigned', 'Follow-Up' => fmt_date($lead['next_followup_date'])] as $k => $v): ?>
                    <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted"><?= $k ?></span><span class="fw-semibold text-end"><?= e($v) ?></span></div>
                <?php endforeach; ?>
            </div>
        </div></div>

        <div class="card mb-3"><div class="card-header"><i class="bi bi-arrow-repeat me-2 text-maroon"></i>Update Status</div><div class="card-body">
            <form method="post" action="<?= url('/leads/' . $lead['id'] . '/status') ?>" class="d-flex gap-2">
                <?= csrf_field() ?>
                <select name="status" class="form-select"><?php foreach ($stages as $s): ?><option <?= $lead['status'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select>
                <button class="btn btn-maroon"><i class="bi bi-check-lg"></i></button>
            </form>
            <?php if ($canAssign): ?>
            <form method="post" action="<?= url('/leads/' . $lead['id'] . '/assign') ?>" class="d-flex gap-2 mt-2">
                <?= csrf_field() ?>
                <select name="assigned_to" class="form-select"><?php foreach ($agents as $a): ?><option value="<?= $a['id'] ?>" <?= $lead['assigned_to'] == $a['id'] ? 'selected' : '' ?>><?= e($a['full_name']) ?></option><?php endforeach; ?></select>
                <button class="btn btn-outline-maroon"><i class="bi bi-person-check"></i></button>
            </form>
            <?php endif; ?>
        </div></div>

        <div class="card"><div class="card-header"><i class="bi bi-buildings me-2 text-maroon"></i>Matching Properties</div><div class="card-body p-0">
            <ul class="list-group list-group-flush">
                <?php foreach ($matches as $m): ?>
                    <li class="list-group-item d-flex justify-content-between"><a href="<?= url('/properties/' . $m['id']) ?>"><?= e($m['project_name']) ?></a><span class="small text-muted"><?= money($m['price']) ?></span></li>
                <?php endforeach; ?>
                <?php if (empty($matches)): ?><li class="list-group-item text-muted small text-center">No matching properties.</li><?php endif; ?>
            </ul>
        </div></div>
    </div>

    <div class="col-lg-8">
        <div class="card mb-3"><div class="card-header"><i class="bi bi-chat-dots me-2 text-maroon"></i>Log Activity</div><div class="card-body">
            <form method="post" action="<?= url('/leads/' . $lead['id'] . '/activity') ?>">
                <?= csrf_field() ?>
                <div class="row g-2">
                    <div class="col-md-3"><select name="type" class="form-select"><option value="note">Note</option><option value="call">Call</option><option value="whatsapp">WhatsApp</option><option value="email">Email</option><option value="followup">Follow-Up</option></select></div>
                    <div class="col-md-6"><input name="description" class="form-control" placeholder="What happened?" required></div>
                    <div class="col-md-3"><input type="date" name="next_followup_date" class="form-control" title="Set next follow-up"></div>
                </div>
                <button class="btn btn-maroon btn-sm mt-2"><i class="bi bi-plus-lg me-1"></i> Add</button>
            </form>
        </div></div>

        <div class="card"><div class="card-header"><i class="bi bi-clock-history me-2 text-maroon"></i>Timeline</div><div class="card-body">
            <ul class="timeline">
                <?php foreach ($timeline as $t): ?>
                    <li>
                        <div class="d-flex justify-content-between">
                            <span class="fw-semibold"><i class="bi bi-<?= $t['type'] === 'call' ? 'telephone' : ($t['type'] === 'whatsapp' ? 'whatsapp' : ($t['type'] === 'status_change' ? 'arrow-repeat' : 'chat-left-text')) ?> me-1 text-maroon"></i><?= e(ucfirst($t['type'])) ?></span>
                            <span class="t-time"><?= fmt_datetime($t['created_at']) ?></span>
                        </div>
                        <div class="small"><?= e($t['description']) ?></div>
                        <div class="t-time"><?= e($t['user_name'] ?? 'System') ?></div>
                    </li>
                <?php endforeach; ?>
                <?php if (empty($timeline)): ?><li class="text-muted small">No activity yet.</li><?php endif; ?>
            </ul>
        </div></div>
    </div>
</div>
