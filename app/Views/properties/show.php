<?php /** @var array $property */ /** @var array $images */ ?>
<div class="d-flex justify-content-between mb-3">
    <a href="<?= url('/properties') ?>" class="btn btn-sm btn-light"><i class="bi bi-arrow-left me-1"></i> Back</a>
    <div>
        <a href="https://wa.me/?text=<?= rawurlencode($property['project_name'] . ' - ' . ($property['location'] ?? '') . ' - ' . ($property['price'] ? money($property['price']) : '')) ?>" target="_blank" class="btn btn-sm btn-success"><i class="bi bi-whatsapp me-1"></i> Share</a>
        <?php if (can('properties.edit')): ?><a href="<?= url('/properties/' . $property['id'] . '/edit') ?>" class="btn btn-sm btn-maroon"><i class="bi bi-pencil me-1"></i> Edit</a><?php endif; ?>
    </div>
</div>
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card mb-3"><div class="card-body">
            <?php if (!empty($images)): ?>
                <img src="<?= e(uploaded($images[0]['file_path'])) ?>" class="w-100 rounded mb-2" style="max-height:340px;object-fit:cover">
                <div class="d-flex flex-wrap gap-1"><?php foreach ($images as $img): ?><img src="<?= e(uploaded($img['file_path'])) ?>" style="width:80px;height:60px;object-fit:cover;border-radius:6px"><?php endforeach; ?></div>
            <?php else: ?>
                <div class="empty-state"><i class="bi bi-image ei"></i><p>No images uploaded.</p></div>
            <?php endif; ?>
        </div></div>
    </div>
    <div class="col-lg-5">
        <div class="card"><div class="card-body">
            <div class="d-flex justify-content-between"><h4 class="text-maroon"><?= e($property['project_name']) ?></h4><?= status_badge($property['status']) ?></div>
            <div class="text-muted"><i class="bi bi-geo-alt"></i> <?= e($property['location']) ?>, <?= e($property['city']) ?></div>
            <h3 class="text-gold mt-2"><?= $property['price'] ? money($property['price']) : 'On Request' ?></h3>
            <div class="small">
                <?php foreach (['Type' => $property['property_type'], 'Size' => $property['size'], 'RERA' => $property['rera_number']] as $k => $v): ?>
                    <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted"><?= $k ?></span><span class="fw-semibold"><?= e($v ?: '—') ?></span></div>
                <?php endforeach; ?>
            </div>
            <?php if ($property['amenities']): ?><div class="mt-3"><div class="fw-semibold small text-maroon">Amenities</div><div class="small"><?= e($property['amenities']) ?></div></div><?php endif; ?>
            <?php if ($property['description']): ?><p class="small text-muted mt-2"><?= e($property['description']) ?></p><?php endif; ?>
            <?php if ($property['brochure']): ?><a href="<?= e(uploaded($property['brochure'])) ?>" target="_blank" class="btn btn-outline-maroon btn-sm mt-2"><i class="bi bi-file-pdf me-1"></i> Download Brochure</a><?php endif; ?>
        </div></div>
    </div>
</div>
