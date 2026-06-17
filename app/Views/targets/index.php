<?php
/** @var array $targets */ /** @var string $scope */ /** @var bool $canAssign */ /** @var array $summary */
use App\Models\Target;
$scopeLabel = ['all' => 'Company-Wide', 'team' => 'My Department', 'own' => 'My'][$scope] ?? '';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h5 class="mb-0 text-maroon"><i class="bi bi-bullseye me-2"></i><?= $scopeLabel ?> Targets</h5>
    <?php if ($canAssign): ?><a href="<?= url('/targets/create') ?>" class="btn btn-maroon"><i class="bi bi-plus-lg me-1"></i> Assign Target</a><?php endif; ?>
</div>

<div class="row g-3 mb-1">
    <div class="col-md-4"><div class="card stat-card accent"><div class="card-body"><i class="bi bi-bullseye stat-icon"></i><div class="stat-value"><?= (int) $summary['count'] ?></div><div class="stat-label">Active Targets</div></div></div></div>
    <div class="col-md-4"><div class="card stat-card accent"><div class="card-body"><i class="bi bi-graph-up stat-icon"></i><div class="stat-value"><?= $summary['pct'] ?>%</div><div class="stat-label">Overall Achievement</div></div></div></div>
    <div class="col-md-4"><div class="card stat-card accent"><div class="card-body"><i class="bi bi-trophy stat-icon"></i><div class="stat-value" style="font-size:18px"><?= money($summary['achieved']) ?></div><div class="stat-label">of <?= money($summary['total']) ?> target</div></div></div></div>
</div>

<div class="card mt-1">
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead><tr><?php if ($scope !== 'own'): ?><th>Employee</th><?php endif; ?><th>Category</th><th>Period</th><th>Target</th><th>Achieved</th><th>Progress</th><th>Deadline</th><?php if ($canAssign): ?><th></th><?php endif; ?></tr></thead>
            <tbody>
            <?php foreach ($targets as $t): $pct = Target::percentage($t);
                $rating = $pct >= 100 ? 'Excellent' : ($pct >= 75 ? 'Good' : ($pct >= 50 ? 'Average' : 'Low')); ?>
                <tr>
                    <?php if ($scope !== 'own'): ?><td class="fw-semibold"><?= e($t['employee_name']) ?><div class="small text-muted"><?= e($t['department_name'] ?? '') ?></div></td><?php endif; ?>
                    <td><?= e($t['category']) ?></td>
                    <td><span class="badge badge-soft badge-secondary"><?= e($t['period_type']) ?></span></td>
                    <td><?= e(number_format((float) $t['target_value'])) ?></td>
                    <td><?= e(number_format((float) $t['achieved_value'])) ?></td>
                    <td style="min-width:150px">
                        <div class="progress"><div class="progress-bar <?= $pct >= 100 ? 'gold' : '' ?>" style="width:<?= $pct ?>%"></div></div>
                        <small class="text-muted"><?= $pct ?>% · <?= $rating ?></small>
                    </td>
                    <td class="small <?= strtotime($t['end_date']) < time() && $t['status'] === 'Active' ? 'text-danger' : '' ?>"><?= fmt_date($t['end_date']) ?></td>
                    <?php if ($canAssign): ?>
                    <td class="text-end">
                        <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#t<?= $t['id'] ?>"><i class="bi bi-pencil"></i></button>
                        <div class="modal fade" id="t<?= $t['id'] ?>" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
                            <form method="post" action="<?= url('/targets/' . $t['id']) ?>">
                                <?= csrf_field() ?>
                                <div class="modal-header"><h5 class="modal-title">Update Target</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
                                <div class="modal-body">
                                    <div class="mb-2"><label class="form-label">Target Value</label><input type="number" step="0.01" name="target_value" class="form-control" value="<?= e($t['target_value']) ?>"></div>
                                    <div class="mb-2"><label class="form-label">Achieved Value</label><input type="number" step="0.01" name="achieved_value" class="form-control" value="<?= e($t['achieved_value']) ?>"></div>
                                    <div class="mb-2"><label class="form-label">Status</label><select name="status" class="form-select"><?php foreach (['Active', 'Completed', 'Missed', 'Cancelled'] as $s): ?><option <?= $t['status'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></div>
                                    <div class="mb-2"><label class="form-label">Reason for change (audit)</label><input name="reason" class="form-control"></div>
                                </div>
                                <div class="modal-footer">
                                    <form method="post" action="<?= url('/targets/' . $t['id'] . '/delete') ?>" data-confirm="Delete this target?" class="me-auto"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger">Delete</button></form>
                                    <button class="btn btn-maroon">Save</button>
                                </div>
                            </form>
                        </div></div></div>
                    </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($targets)): ?><tr><td colspan="8"><div class="empty-state"><i class="bi bi-bullseye ei"></i><p>No targets <?= $scope === 'own' ? 'assigned to you' : 'found' ?>.</p></div></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<p class="text-muted small mt-2"><i class="bi bi-shield-lock me-1"></i>
    <?php if ($scope === 'own'): ?>You can only view your own targets and achievement.
    <?php elseif ($scope === 'team'): ?>You can view and assign targets only within your own department.
    <?php else: ?>You have company-wide visibility of all targets.<?php endif; ?>
</p>
