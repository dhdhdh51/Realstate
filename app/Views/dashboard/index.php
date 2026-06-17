<?php
/** @var array $stats */
/** @var string $role */
use App\Models\Target;
?>
<div class="row g-3 mb-1">
    <?php foreach ($stats as $s): ?>
        <div class="col-6 col-xl-3">
            <a href="<?= url($s[3]) ?>" class="text-decoration-none">
                <div class="card stat-card accent h-100">
                    <div class="card-body">
                        <i class="bi <?= $s[2] ?> stat-icon"></i>
                        <div class="stat-value"><?= is_numeric($s[1]) ? number_format((float) $s[1]) : e($s[1]) ?></div>
                        <div class="stat-label"><?= e($s[0]) ?></div>
                    </div>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<?php if (in_array($role, ['super_admin', 'admin', 'hr'], true)): ?>
    <div class="row g-3 mt-1">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header"><span><i class="bi bi-funnel me-2 text-maroon"></i>Lead Pipeline</span></div>
                <div class="card-body">
                    <canvas id="pipelineChart" height="120"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><span><i class="bi bi-cash-stack me-2 text-maroon"></i>This Month</span></div>
                <div class="card-body">
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Sales Value</span><span class="fw-bold text-maroon"><?= money($revenue_mtd ?? 0) ?></span>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Collections</span><span class="fw-bold text-gold"><?= money($collection_mtd ?? 0) ?></span>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Present Today</span><span class="fw-bold"><?= (int) ($present_today ?? 0) ?></span>
                    </div>
                    <div class="d-flex justify-content-between py-2">
                        <span class="text-muted">On Leave Today</span><span class="fw-bold"><?= (int) ($on_leave_today ?? 0) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mt-1">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header"><span><i class="bi bi-person-lines-fill me-2 text-maroon"></i>Recent Leads</span>
                    <a href="<?= url('/leads') ?>" class="btn btn-sm btn-outline-maroon">View All</a></div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Lead</th><th>Source</th><th>Agent</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach (($recent_leads ?? []) as $l): ?>
                            <tr>
                                <td><a href="<?= url('/leads/' . $l['id']) ?>" class="fw-semibold"><?= e($l['name']) ?></a><div class="small text-muted"><?= e($l['mobile']) ?></div></td>
                                <td><span class="small"><?= e($l['source']) ?></span></td>
                                <td class="small"><?= e($l['agent_name'] ?? '—') ?></td>
                                <td><?= status_badge($l['status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($recent_leads)): ?><tr><td colspan="4" class="text-center text-muted py-4">No leads yet.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header"><span><i class="bi bi-trophy me-2 text-gold"></i>Top Performers (Revenue)</span></div>
                <div class="card-body">
                    <?php foreach (($top_performers ?? []) as $i => $p):
                        $pct = $p['target'] > 0 ? min(100, round($p['achieved'] / $p['target'] * 100)) : 0; ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="fw-semibold"><?= ($i + 1) ?>. <?= e($p['full_name']) ?></span>
                                <span class="small text-muted"><?= money($p['achieved']) ?></span>
                            </div>
                            <div class="progress"><div class="progress-bar <?= $i === 0 ? 'gold' : '' ?>" style="width:<?= $pct ?>%"></div></div>
                        </div>
                    <?php endforeach; ?>
                    <?php if (empty($top_performers)): ?><div class="text-muted text-center py-4">No target data yet.</div><?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php ob_start(); ?>
    <script>
        var ctx = document.getElementById('pipelineChart');
        if (ctx) {
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: <?= json_encode(array_keys($pipeline ?? [])) ?>,
                    datasets: [{
                        label: 'Leads',
                        data: <?= json_encode(array_values($pipeline ?? [])) ?>,
                        backgroundColor: getComputedStyle(document.documentElement).getPropertyValue('--maroon').trim(),
                        borderRadius: 6
                    }]
                },
                options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
            });
        }
    </script>
    <?php $scripts = ob_get_clean(); ?>

<?php elseif ($role === 'manager'): ?>
    <div class="card mt-3">
        <div class="card-header"><span><i class="bi bi-bullseye me-2 text-maroon"></i>Team Targets</span>
            <a href="<?= url('/targets') ?>" class="btn btn-sm btn-outline-maroon">Manage</a></div>
        <div class="card-body p-0">
            <table class="table table-hover mb-0">
                <thead><tr><th>Employee</th><th>Category</th><th>Target</th><th>Achieved</th><th>Progress</th></tr></thead>
                <tbody>
                <?php foreach (($team_targets ?? []) as $t): $pct = Target::percentage($t); ?>
                    <tr>
                        <td class="fw-semibold"><?= e($t['employee_name']) ?></td>
                        <td><?= e($t['category']) ?></td>
                        <td><?= e(number_format((float) $t['target_value'])) ?></td>
                        <td><?= e(number_format((float) $t['achieved_value'])) ?></td>
                        <td style="min-width:140px"><div class="progress"><div class="progress-bar" style="width:<?= $pct ?>%"></div></div><small class="text-muted"><?= $pct ?>%</small></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($team_targets)): ?><tr><td colspan="5" class="text-center text-muted py-4">No active team targets.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php else: ?>
    <div class="row g-3 mt-1">
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header"><span><i class="bi bi-fingerprint me-2 text-maroon"></i>Today's Attendance</span></div>
                <div class="card-body text-center">
                    <?php if ($today_attendance ?? null): ?>
                        <div class="mb-2"><?= status_badge($today_attendance['status']) ?></div>
                        <div class="row text-center">
                            <div class="col"><div class="text-muted small">Check In</div><div class="fw-bold"><?= $today_attendance['check_in'] ? fmt_date($today_attendance['check_in'], 'h:i A') : '—' ?></div></div>
                            <div class="col"><div class="text-muted small">Check Out</div><div class="fw-bold"><?= $today_attendance['check_out'] ? fmt_date($today_attendance['check_out'], 'h:i A') : '—' ?></div></div>
                        </div>
                    <?php else: ?>
                        <div class="empty-state py-3"><i class="bi bi-clock ei"></i><p class="mt-2">You haven't marked attendance today.</p></div>
                    <?php endif; ?>
                    <a href="<?= url('/attendance') ?>" class="btn btn-maroon mt-2 w-100"><i class="bi bi-fingerprint me-1"></i> Go to Attendance</a>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header"><span><i class="bi bi-bullseye me-2 text-maroon"></i>My Targets</span></div>
                <div class="card-body">
                    <?php foreach (($my_targets ?? []) as $t): $pct = Target::percentage($t); ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="fw-semibold"><?= e($t['category']) ?> <small class="text-muted">(<?= e($t['period_type']) ?>)</small></span>
                                <span class="small"><?= e(number_format((float) $t['achieved_value'])) ?> / <?= e(number_format((float) $t['target_value'])) ?></span>
                            </div>
                            <div class="progress"><div class="progress-bar <?= $pct >= 100 ? 'gold' : '' ?>" style="width:<?= $pct ?>%"></div></div>
                        </div>
                    <?php endforeach; ?>
                    <?php if (empty($my_targets)): ?><div class="text-muted text-center py-4">No active targets assigned.</div><?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mt-1">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><span><i class="bi bi-check2-square me-2 text-maroon"></i>My Tasks</span></div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <tbody>
                        <?php foreach (($my_tasks ?? []) as $t): ?>
                            <tr><td><div class="fw-semibold"><?= e($t['title']) ?></div><small class="text-muted"><?= fmt_datetime($t['due_date']) ?></small></td><td class="text-end"><?= status_badge($t['status']) ?></td></tr>
                        <?php endforeach; ?>
                        <?php if (empty($my_tasks)): ?><tr><td class="text-center text-muted py-4">No tasks assigned.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><span><i class="bi bi-telephone me-2 text-maroon"></i>Upcoming Follow-ups</span></div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <tbody>
                        <?php foreach (($my_followups ?? []) as $l): ?>
                            <tr><td><a href="<?= url('/leads/' . $l['id']) ?>" class="fw-semibold"><?= e($l['name']) ?></a><div class="small text-muted"><?= e($l['mobile']) ?></div></td><td class="text-end small"><?= fmt_date($l['next_followup_date']) ?></td></tr>
                        <?php endforeach; ?>
                        <?php if (empty($my_followups)): ?><tr><td class="text-center text-muted py-4">No follow-ups scheduled.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
