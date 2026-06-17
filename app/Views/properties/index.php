<?php /** @var array $properties */ /** @var array $statuses */ /** @var ?string $status */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div class="btn-group">
        <a href="<?= url('/properties') ?>" class="btn btn-sm <?= !$status ? 'btn-maroon' : 'btn-light' ?>">All</a>
        <?php foreach ($statuses as $s): ?><a href="<?= url('/properties?status=' . urlencode($s)) ?>" class="btn btn-sm <?= $status === $s ? 'btn-maroon' : 'btn-light' ?>"><?= $s ?></a><?php endforeach; ?>
    </div>
    <?php if (can('properties.create')): ?><a href="<?= url('/properties/create') ?>" class="btn btn-maroon"><i class="bi bi-plus-lg me-1"></i> Add Property</a><?php endif; ?>
</div>

<div class="row g-3">
    <?php foreach ($properties as $p): ?>
        <div class="col-md-6 col-xl-4">
            <div class="card h-100">
                <div style="height:160px;background:#f0eaea url('<?= $p['primary_image'] ? e(uploaded($p['primary_image'])) : '' ?>') center/cover;border-radius:14px 14px 0 0;position:relative">
                    <span style="position:absolute;top:10px;right:10px"><?= status_badge($p['status']) ?></span>
                    <?php if (!$p['primary_image']): ?><div class="d-flex align-items-center justify-content-center h-100 text-maroon" style="opacity:.3;font-size:40px"><i class="bi bi-buildings"></i></div><?php endif; ?>
                </div>
                <div class="card-body">
                    <h6 class="fw-bold text-maroon mb-1"><a href="<?= url('/properties/' . $p['id']) ?>" class="text-maroon"><?= e($p['project_name']) ?></a></h6>
                    <div class="small text-muted mb-2"><i class="bi bi-geo-alt"></i> <?= e($p['location'] ?? '') ?>, <?= e($p['city'] ?? '') ?></div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold"><?= $p['price'] ? money($p['price']) : 'On Request' ?></span>
                        <span class="badge badge-soft badge-secondary"><?= e($p['property_type']) ?></span>
                    </div>
                    <div class="small text-muted mt-1"><?= e($p['size'] ?? '') ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    <?php if (empty($properties)): ?><div class="col-12"><div class="empty-state"><i class="bi bi-buildings ei"></i><p>No properties found.</p></div></div><?php endif; ?>
</div>
