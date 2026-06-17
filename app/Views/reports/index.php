<?php
/** @var array $leadSources */ /** @var array $agentPerf */ /** @var array $deptCost */
/** @var array $salesSummary */ /** @var float $collection */ /** @var array $inventory */
?>
<div class="row g-3 mb-1">
    <div class="col-md-4"><div class="card stat-card accent"><div class="card-body"><i class="bi bi-journal-check stat-icon"></i><div class="stat-value"><?= (int) $salesSummary['bookings'] ?></div><div class="stat-label">Total Bookings</div></div></div></div>
    <div class="col-md-4"><div class="card stat-card accent"><div class="card-body"><i class="bi bi-cash-stack stat-icon"></i><div class="stat-value" style="font-size:18px"><?= money($salesSummary['value']) ?></div><div class="stat-label">Sales Value</div></div></div></div>
    <div class="col-md-4"><div class="card stat-card accent"><div class="card-body"><i class="bi bi-wallet stat-icon"></i><div class="stat-value" style="font-size:18px"><?= money($collection) ?></div><div class="stat-label">Total Collection</div></div></div></div>
</div>

<div class="row g-3 mt-1">
    <div class="col-lg-6"><div class="card h-100"><div class="card-header"><i class="bi bi-funnel me-2 text-maroon"></i>Lead Source Performance</div><div class="card-body p-0">
        <table class="table mb-0"><thead><tr><th>Source</th><th>Total</th><th>Won</th><th>Conv. %</th></tr></thead><tbody>
        <?php foreach ($leadSources as $s): $conv = $s['total'] > 0 ? round($s['won'] / $s['total'] * 100, 1) : 0; ?>
            <tr><td><?= e($s['source']) ?></td><td><?= (int) $s['total'] ?></td><td><?= (int) $s['won'] ?></td><td><span class="badge badge-soft badge-<?= $conv >= 30 ? 'success' : 'warning' ?>"><?= $conv ?>%</span></td></tr>
        <?php endforeach; ?>
        <?php if (empty($leadSources)): ?><tr><td colspan="4" class="text-center text-muted py-3">No data.</td></tr><?php endif; ?>
        </tbody></table>
    </div></div></div>

    <div class="col-lg-6"><div class="card h-100"><div class="card-header"><i class="bi bi-house-gear me-2 text-maroon"></i>Property Inventory</div><div class="card-body">
        <?php $invMap = []; foreach ($inventory as $i) { $invMap[$i['status']] = (int) $i['c']; } ?>
        <?php foreach (['Available', 'Hold', 'Booked', 'Sold', 'Cancelled'] as $st): ?>
            <div class="d-flex justify-content-between py-2 border-bottom"><span><?= status_badge($st) ?></span><span class="fw-bold"><?= $invMap[$st] ?? 0 ?></span></div>
        <?php endforeach; ?>
    </div></div></div>
</div>

<div class="row g-3 mt-1">
    <div class="col-lg-7"><div class="card h-100"><div class="card-header"><i class="bi bi-person-badge me-2 text-maroon"></i>Agent Performance</div><div class="card-body p-0">
        <table class="table mb-0"><thead><tr><th>Agent</th><th>Leads</th><th>Won</th><th>Sales Value</th></tr></thead><tbody>
        <?php foreach ($agentPerf as $a): ?>
            <tr><td class="fw-semibold"><?= e($a['full_name']) ?></td><td><?= (int) $a['leads'] ?></td><td><?= (int) $a['won'] ?></td><td><?= money($a['sales']) ?></td></tr>
        <?php endforeach; ?>
        <?php if (empty($agentPerf)): ?><tr><td colspan="4" class="text-center text-muted py-3">No data.</td></tr><?php endif; ?>
        </tbody></table>
    </div></div></div>

    <div class="col-lg-5"><div class="card h-100"><div class="card-header"><i class="bi bi-building me-2 text-maroon"></i>Department Salary Cost</div><div class="card-body p-0">
        <table class="table mb-0"><thead><tr><th>Department</th><th>Headcount</th><th>Monthly Gross</th></tr></thead><tbody>
        <?php foreach ($deptCost as $d): if ((int) $d['headcount'] === 0) continue; ?>
            <tr><td><?= e($d['name']) ?></td><td><?= (int) $d['headcount'] ?></td><td><?= money($d['gross']) ?></td></tr>
        <?php endforeach; ?>
        </tbody></table>
    </div></div></div>
</div>
