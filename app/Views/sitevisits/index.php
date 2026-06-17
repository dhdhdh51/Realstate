<?php /** @var array $visits */ /** @var array $statuses */ ?>
<div class="d-flex justify-content-end mb-3">
    <?php if (can('sitevisits.create')): ?><a href="<?= url('/site-visits/create') ?>" class="btn btn-maroon"><i class="bi bi-plus-lg me-1"></i> Schedule Visit</a><?php endif; ?>
</div>
<div class="card"><div class="card-body p-0">
    <table class="table table-hover mb-0">
        <thead><tr><th>Code</th><th>Lead</th><th>Property</th><th>Agent</th><th>Scheduled</th><th>Status</th><th class="text-end">Action</th></tr></thead>
        <tbody>
        <?php foreach ($visits as $v): ?>
            <tr>
                <td class="fw-semibold"><?= e($v['visit_code']) ?></td>
                <td><?= e($v['lead_name'] ?? '—') ?></td>
                <td><?= e($v['project_name'] ?? '—') ?></td>
                <td class="small"><?= e($v['agent_name'] ?? '—') ?></td>
                <td class="small"><?= fmt_datetime($v['scheduled_at']) ?></td>
                <td><?= status_badge($v['status']) ?></td>
                <td class="text-end">
                    <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#v<?= $v['id'] ?>"><i class="bi bi-pencil"></i></button>
                    <div class="modal fade" id="v<?= $v['id'] ?>" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
                        <form method="post" action="<?= url('/site-visits/' . $v['id']) ?>">
                            <?= csrf_field() ?>
                            <div class="modal-header"><h5 class="modal-title">Update Visit <?= e($v['visit_code']) ?></h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body">
                                <div class="mb-2"><label class="form-label">Status</label><select name="status" class="form-select"><?php foreach ($statuses as $s): ?><option <?= $v['status'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></div>
                                <div class="mb-2"><label class="form-label">Reschedule</label><input type="datetime-local" name="scheduled_at" class="form-control"></div>
                                <div class="mb-2"><label class="form-label">Customer Feedback</label><textarea name="feedback" class="form-control"><?= e($v['feedback']) ?></textarea></div>
                            </div>
                            <div class="modal-footer"><button class="btn btn-maroon">Save</button></div>
                        </form>
                    </div></div></div>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($visits)): ?><tr><td colspan="7"><div class="empty-state"><i class="bi bi-geo-alt ei"></i><p>No site visits scheduled.</p></div></td></tr><?php endif; ?>
        </tbody>
    </table>
</div></div>
