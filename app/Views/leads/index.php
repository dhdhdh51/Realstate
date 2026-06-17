<?php /** @var array $leads */ /** @var array $pipeline */ /** @var array $sources */ /** @var array $stages */ /** @var array $filters */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div class="pipeline" style="flex:1">
        <?php foreach ($pipeline as $stage => $count): ?>
            <a href="<?= url('/leads?status=' . urlencode($stage)) ?>" class="text-decoration-none">
                <span class="kpi-pill me-1 mb-1"><?= e($stage) ?> <span class="count" style="position:static;float:none;margin-left:4px"><?= $count ?></span></span>
            </a>
        <?php endforeach; ?>
    </div>
    <?php if (can('leads.create')): ?><a href="<?= url('/leads/create') ?>" class="btn btn-maroon"><i class="bi bi-plus-lg me-1"></i> New Lead</a><?php endif; ?>
</div>

<form method="get" class="card mb-3"><div class="card-body d-flex flex-wrap gap-2 align-items-end">
    <div><label class="form-label">Status</label><select name="status" class="form-select"><option value="">All</option><?php foreach ($stages as $s): ?><option <?= ($filters['status'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></div>
    <div><label class="form-label">Source</label><select name="source" class="form-select"><option value="">All</option><?php foreach ($sources as $s): ?><option <?= ($filters['source'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></div>
    <button class="btn btn-outline-maroon"><i class="bi bi-funnel me-1"></i> Filter</button>
    <a href="<?= url('/leads') ?>" class="btn btn-light">Reset</a>
</div></form>

<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead><tr><th>Lead</th><th>Source</th><th>Budget</th><th>Location</th><th>Agent</th><th>Follow-Up</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($leads as $l): ?>
                <tr>
                    <td><a href="<?= url('/leads/' . $l['id']) ?>" class="fw-semibold"><?= e($l['name']) ?></a><div class="small text-muted"><?= e($l['lead_code']) ?> · <?= e($l['mobile']) ?></div></td>
                    <td><span class="small"><?= e($l['source']) ?></span></td>
                    <td><?= $l['budget'] ? money($l['budget']) : '—' ?></td>
                    <td class="small"><?= e($l['preferred_location'] ?? '—') ?></td>
                    <td class="small"><?= e($l['agent_name'] ?? 'Unassigned') ?></td>
                    <td class="small <?= $l['next_followup_date'] && strtotime($l['next_followup_date']) < time() ? 'text-danger fw-semibold' : '' ?>"><?= fmt_date($l['next_followup_date']) ?></td>
                    <td><?= status_badge($l['status']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($leads)): ?><tr><td colspan="7"><div class="empty-state"><i class="bi bi-person-lines-fill ei"></i><p>No leads found.</p></div></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
