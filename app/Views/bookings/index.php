<?php /** @var array $bookings */ /** @var array $statuses */ ?>
<div class="d-flex justify-content-end mb-3">
    <?php if (can('bookings.create')): ?><a href="<?= url('/bookings/create') ?>" class="btn btn-maroon"><i class="bi bi-plus-lg me-1"></i> New Booking</a><?php endif; ?>
</div>
<div class="card"><div class="card-body p-0">
    <table class="table table-hover mb-0">
        <thead><tr><th>Code</th><th>Customer</th><th>Property</th><th>Agent</th><th>Value</th><th>Collected</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($bookings as $b): ?>
            <tr>
                <td><a href="<?= url('/bookings/' . $b['id']) ?>" class="fw-semibold"><?= e($b['booking_code']) ?></a></td>
                <td><?= e($b['customer_name']) ?></td>
                <td class="small"><?= e($b['project_name'] ?? '—') ?></td>
                <td class="small"><?= e($b['agent_name'] ?? '—') ?></td>
                <td><?= money($b['total_amount']) ?></td>
                <td><span class="text-gold fw-semibold"><?= money($b['collected']) ?></span></td>
                <td><?= status_badge($b['status']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($bookings)): ?><tr><td colspan="7"><div class="empty-state"><i class="bi bi-journal-check ei"></i><p>No bookings yet.</p></div></td></tr><?php endif; ?>
        </tbody>
    </table>
</div></div>
