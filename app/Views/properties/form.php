<?php
/** @var array|null $property */ /** @var array $types */ /** @var array $statuses */
$isEdit = $property !== null;
$action = $isEdit ? url('/properties/' . $property['id']) : url('/properties');
$val = fn (string $k) => e($property[$k] ?? old($k));
?>
<div class="mb-3"><a href="<?= url('/properties') ?>" class="btn btn-sm btn-light"><i class="bi bi-arrow-left me-1"></i> Back</a></div>
<form method="post" action="<?= $action ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card"><div class="card-header"><i class="bi bi-buildings me-2 text-maroon"></i>Property Details</div><div class="card-body">
                <div class="row g-3">
                    <div class="col-md-8"><label class="form-label required">Project / Property Name</label><input name="project_name" class="form-control" value="<?= $val('project_name') ?>" required></div>
                    <div class="col-md-4"><label class="form-label">Type</label><select name="property_type" class="form-select"><?php foreach ($types as $t): ?><option <?= ($property['property_type'] ?? '') === $t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-6"><label class="form-label">Location</label><input name="location" class="form-control" value="<?= $val('location') ?>"></div>
                    <div class="col-md-3"><label class="form-label">City</label><input name="city" class="form-control" value="<?= $val('city') ?>"></div>
                    <div class="col-md-3"><label class="form-label">Status</label><select name="status" class="form-select"><?php foreach ($statuses as $s): ?><option <?= ($property['status'] ?? 'Available') === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-4"><label class="form-label">Price</label><input type="number" step="0.01" name="price" class="form-control" value="<?= $val('price') ?>"></div>
                    <div class="col-md-4"><label class="form-label">Size</label><input name="size" class="form-control" placeholder="e.g. 1450 sqft" value="<?= $val('size') ?>"></div>
                    <div class="col-md-4"><label class="form-label">RERA Number</label><input name="rera_number" class="form-control" value="<?= $val('rera_number') ?>"></div>
                    <div class="col-12"><label class="form-label">Amenities</label><input name="amenities" class="form-control" placeholder="Comma separated" value="<?= $val('amenities') ?>"></div>
                    <div class="col-12"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="3"><?= $val('description') ?></textarea></div>
                    <div class="col-md-6"><label class="form-label">Map Latitude</label><input name="map_lat" class="form-control" value="<?= $val('map_lat') ?>"></div>
                    <div class="col-md-6"><label class="form-label">Map Longitude</label><input name="map_lng" class="form-control" value="<?= $val('map_lng') ?>"></div>
                </div>
            </div></div>
        </div>
        <div class="col-lg-4">
            <div class="card"><div class="card-header"><i class="bi bi-images me-2 text-maroon"></i>Media</div><div class="card-body">
                <div class="mb-3"><label class="form-label">Images (multiple)</label><input type="file" name="images[]" accept="image/*" multiple class="form-control"></div>
                <div class="mb-3"><label class="form-label">Brochure (PDF)</label><input type="file" name="brochure" accept=".pdf" class="form-control"></div>
                <?php if (!empty($images)): ?>
                    <div class="d-flex flex-wrap gap-1"><?php foreach ($images as $img): ?><img src="<?= e(uploaded($img['file_path'])) ?>" style="width:60px;height:48px;object-fit:cover;border-radius:6px"><?php endforeach; ?></div>
                <?php endif; ?>
                <button class="btn btn-maroon w-100 mt-3"><i class="bi bi-save me-1"></i> <?= $isEdit ? 'Update Property' : 'Create Property' ?></button>
            </div></div>
        </div>
    </div>
</form>
