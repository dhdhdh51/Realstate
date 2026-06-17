<?php
/** @var array $shifts */ /** @var bool $canManage */
$weekdays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
$shiftForm = function (?array $s) use ($weekdays) {
    $offs = $s ? explode(',', (string) $s['weekly_offs']) : ['Sunday'];
    ob_start(); ?>
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label required">Shift Name</label><input name="name" class="form-control" value="<?= e($s['name'] ?? '') ?>" required></div>
        <div class="col-md-3"><label class="form-label required">Start Time</label><input type="time" name="start_time" class="form-control" value="<?= e($s['start_time'] ?? '10:00') ?>" required></div>
        <div class="col-md-3"><label class="form-label required">End Time</label><input type="time" name="end_time" class="form-control" value="<?= e($s['end_time'] ?? '19:00') ?>" required></div>
        <div class="col-md-3"><label class="form-label">Check-In Grace (min)</label><input type="number" name="checkin_grace" class="form-control" value="<?= e($s['checkin_grace'] ?? 15) ?>"></div>
        <div class="col-md-3"><label class="form-label">Check-Out Grace (min)</label><input type="number" name="checkout_grace" class="form-control" value="<?= e($s['checkout_grace'] ?? 0) ?>"></div>
        <div class="col-md-3"><label class="form-label">Lunch Start</label><input type="time" name="lunch_start" class="form-control" value="<?= e($s['lunch_start'] ?? '') ?>"></div>
        <div class="col-md-3"><label class="form-label">Lunch End</label><input type="time" name="lunch_end" class="form-control" value="<?= e($s['lunch_end'] ?? '') ?>"></div>
        <div class="col-md-6"><label class="form-label">Min Full-Day Hours</label><input type="number" step="0.5" name="min_full_day_hours" class="form-control" value="<?= e($s['min_full_day_hours'] ?? 8) ?>"></div>
        <div class="col-md-6"><label class="form-label">Min Half-Day Hours</label><input type="number" step="0.5" name="min_half_day_hours" class="form-control" value="<?= e($s['min_half_day_hours'] ?? 4) ?>"></div>
        <div class="col-12">
            <label class="form-label">Weekly Off Days</label>
            <div class="d-flex flex-wrap gap-3">
                <?php foreach ($weekdays as $day): ?>
                    <div class="form-check"><input class="form-check-input" type="checkbox" name="weekly_offs[]" value="<?= $day ?>" id="<?= ($s['id'] ?? 'new') . $day ?>" <?= in_array($day, $offs, true) ? 'checked' : '' ?>><label class="form-check-label small" for="<?= ($s['id'] ?? 'new') . $day ?>"><?= $day ?></label></div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="col-md-4"><label class="form-label">Office Location</label><input name="office_location" class="form-control" value="<?= e($s['office_location'] ?? '') ?>"></div>
        <div class="col-md-3"><label class="form-label">Office Latitude</label><input name="office_lat" class="form-control" value="<?= e($s['office_lat'] ?? '') ?>"></div>
        <div class="col-md-3"><label class="form-label">Office Longitude</label><input name="office_lng" class="form-control" value="<?= e($s['office_lng'] ?? '') ?>"></div>
        <div class="col-md-2"><label class="form-label">Geofence (m)</label><input type="number" name="geofence_radius" class="form-control" value="<?= e($s['geofence_radius'] ?? 200) ?>"></div>
        <div class="col-12 d-flex flex-wrap gap-4">
            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="overtime_eligible" value="1" <?= !empty($s['overtime_eligible']) ? 'checked' : '' ?>><label class="form-check-label">Overtime Eligible</label></div>
            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="field_attendance_allowed" value="1" <?= !empty($s['field_attendance_allowed']) ? 'checked' : '' ?>><label class="form-check-label">Field Attendance Allowed</label></div>
            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="gps_required" value="1" <?= !empty($s['gps_required']) ? 'checked' : '' ?>><label class="form-check-label">GPS Attendance Required</label></div>
        </div>
    </div>
    <?php return ob_get_clean();
};
?>
<?php if ($canManage): ?>
<div class="d-flex justify-content-end mb-3">
    <button class="btn btn-maroon" data-bs-toggle="modal" data-bs-target="#addShift"><i class="bi bi-plus-lg me-1"></i> New Shift</button>
</div>
<?php endif; ?>

<div class="row g-3">
    <?php foreach ($shifts as $s): ?>
        <div class="col-md-6 col-xl-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <h6 class="fw-bold text-maroon"><i class="bi bi-clock-history me-1"></i><?= e($s['name']) ?></h6>
                        <?php if ($canManage): ?><button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#editShift<?= $s['id'] ?>"><i class="bi bi-pencil"></i></button><?php endif; ?>
                    </div>
                    <div class="fs-5 fw-bold"><?= fmt_date($s['start_time'] ? '2000-01-01 ' . $s['start_time'] : null, 'h:i A') ?> – <?= fmt_date($s['end_time'] ? '2000-01-01 ' . $s['end_time'] : null, 'h:i A') ?></div>
                    <div class="text-muted small mb-2">Grace <?= (int) $s['checkin_grace'] ?> min &middot; Full day <?= e($s['min_full_day_hours']) ?>h</div>
                    <div class="d-flex flex-wrap gap-1">
                        <span class="badge badge-soft badge-secondary">Off: <?= e($s['weekly_offs']) ?></span>
                        <?php if ($s['overtime_eligible']): ?><span class="badge badge-soft badge-info">OT</span><?php endif; ?>
                        <?php if ($s['field_attendance_allowed']): ?><span class="badge badge-soft badge-warning">Field</span><?php endif; ?>
                        <?php if ($s['gps_required']): ?><span class="badge badge-soft badge-success">GPS</span><?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php if ($canManage): ?>
        <div class="modal fade" id="editShift<?= $s['id'] ?>" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
            <form method="post" action="<?= url('/shifts/' . $s['id']) ?>">
                <?= csrf_field() ?>
                <div class="modal-header"><h5 class="modal-title">Edit Shift</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body"><?= $shiftForm($s) ?></div>
                <div class="modal-footer">
                    <form method="post" action="<?= url('/shifts/' . $s['id'] . '/delete') ?>" data-confirm="Delete this shift?" class="me-auto"><?= csrf_field() ?><button class="btn btn-outline-danger btn-sm">Delete</button></form>
                    <button class="btn btn-maroon">Save Changes</button>
                </div>
            </form>
        </div></div></div>
        <?php endif; ?>
    <?php endforeach; ?>
</div>

<?php if ($canManage): ?>
<div class="modal fade" id="addShift" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
    <form method="post" action="<?= url('/shifts') ?>">
        <?= csrf_field() ?>
        <div class="modal-header"><h5 class="modal-title">New Shift</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body"><?= $shiftForm(null) ?></div>
        <div class="modal-footer"><button class="btn btn-maroon">Create Shift</button></div>
    </form>
</div></div></div>
<?php endif; ?>
