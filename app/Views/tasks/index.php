<?php /** @var array $tasks */ /** @var array $employees */ /** @var bool $canAssign */ ?>
<div class="d-flex justify-content-end mb-3">
    <?php if ($canAssign): ?><button class="btn btn-maroon" data-bs-toggle="modal" data-bs-target="#addTask"><i class="bi bi-plus-lg me-1"></i> Assign Task</button><?php endif; ?>
</div>
<div class="card"><div class="card-body p-0">
    <table class="table table-hover mb-0">
        <thead><tr><th>Task</th><th>Type</th><th>Assignee</th><th>Priority</th><th>Due</th><th>Status</th><th class="text-end">Action</th></tr></thead>
        <tbody>
        <?php foreach ($tasks as $t):
            $overdue = $t['due_date'] && strtotime($t['due_date']) < time() && $t['status'] !== 'Completed'; ?>
            <tr>
                <td class="fw-semibold"><?= e($t['title']) ?><?php if ($t['lead_name']): ?><div class="small text-muted">Lead: <?= e($t['lead_name']) ?></div><?php endif; ?></td>
                <td><span class="badge badge-soft badge-secondary"><?= e($t['type']) ?></span></td>
                <td class="small"><?= e($t['assignee_name'] ?? '—') ?></td>
                <td><?= status_badge($t['priority'] === 'Urgent' || $t['priority'] === 'High' ? 'Late' : 'Scheduled') ?><span class="ms-1 small"><?= e($t['priority']) ?></span></td>
                <td class="small <?= $overdue ? 'text-danger fw-semibold' : '' ?>"><?= fmt_datetime($t['due_date']) ?></td>
                <td><?= status_badge($overdue ? 'Overdue' : $t['status']) ?></td>
                <td class="text-end">
                    <form method="post" action="<?= url('/tasks/' . $t['id'] . '/status') ?>" class="d-inline">
                        <?= csrf_field() ?>
                        <select name="status" class="form-select form-select-sm d-inline-block" style="width:auto" onchange="this.form.submit()">
                            <?php foreach (['Pending', 'In Progress', 'Completed', 'Cancelled'] as $s): ?><option <?= $t['status'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
                        </select>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($tasks)): ?><tr><td colspan="7"><div class="empty-state"><i class="bi bi-check2-square ei"></i><p>No tasks.</p></div></td></tr><?php endif; ?>
        </tbody>
    </table>
</div></div>

<?php if ($canAssign): ?>
<div class="modal fade" id="addTask" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <form method="post" action="<?= url('/tasks') ?>">
        <?= csrf_field() ?>
        <div class="modal-header"><h5 class="modal-title">Assign Task</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="mb-2"><label class="form-label required">Title</label><input name="title" class="form-control" required></div>
            <div class="mb-2"><label class="form-label">Description</label><textarea name="description" class="form-control"></textarea></div>
            <div class="row g-2">
                <div class="col-6"><label class="form-label">Type</label><select name="type" class="form-select"><?php foreach (['Daily', 'Call', 'Meeting', 'Site Visit', 'Follow-Up', 'Other'] as $t): ?><option><?= $t ?></option><?php endforeach; ?></select></div>
                <div class="col-6"><label class="form-label">Priority</label><select name="priority" class="form-select"><?php foreach (['Low', 'Medium', 'High', 'Urgent'] as $p): ?><option <?= $p === 'Medium' ? 'selected' : '' ?>><?= $p ?></option><?php endforeach; ?></select></div>
                <div class="col-6"><label class="form-label">Assign To</label><select name="assigned_to" class="form-select"><option value="">—</option><?php foreach ($employees as $e): ?><option value="<?= $e['id'] ?>"><?= e($e['full_name']) ?></option><?php endforeach; ?></select></div>
                <div class="col-6"><label class="form-label">Due Date</label><input type="datetime-local" name="due_date" class="form-control"></div>
            </div>
        </div>
        <div class="modal-footer"><button class="btn btn-maroon">Assign</button></div>
    </form>
</div></div></div>
<?php endif; ?>
