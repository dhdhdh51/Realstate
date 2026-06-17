<?php
/** @var array $employee */ /** @var array|null $shift */ /** @var array|null $today */
/** @var ?string $dayContext */ /** @var array $records */ /** @var array $summary */
/** @var array $corrections */ /** @var int $month */ /** @var int $year */
$canField = $shift && $shift['field_attendance_allowed'];
?>
<div class="row g-3">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><i class="bi bi-fingerprint me-2 text-maroon"></i>Mark Attendance — <?= fmt_date(today(), 'l, d M Y') ?></div>
            <div class="card-body text-center">
                <?php if ($dayContext): ?>
                    <div class="alert alert-secondary"><i class="bi bi-info-circle me-1"></i>Today is a <strong><?= e($dayContext) ?></strong>.</div>
                <?php endif; ?>

                <?php if ($today): ?>
                    <div class="mb-3"><?= status_badge($today['status']) ?></div>
                    <div class="row text-center mb-3">
                        <div class="col"><div class="text-muted small">Check In</div><div class="fw-bold fs-5"><?= $today['check_in'] ? fmt_date($today['check_in'], 'h:i A') : '—' ?></div></div>
                        <div class="col"><div class="text-muted small">Check Out</div><div class="fw-bold fs-5"><?= $today['check_out'] ? fmt_date($today['check_out'], 'h:i A') : '—' ?></div></div>
                        <div class="col"><div class="text-muted small">Hours</div><div class="fw-bold fs-5"><?= e($today['working_hours']) ?></div></div>
                    </div>
                    <?php if (!$today['check_out']): ?>
                        <form method="post" action="<?= url('/attendance/check-out') ?>" onsubmit="captureGeo('co_lat','co_lng')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="lat" id="co_lat"><input type="hidden" name="lng" id="co_lng">
                            <button class="btn btn-gold btn-lg w-100"><i class="bi bi-box-arrow-right me-1"></i> Check Out</button>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-success mb-0"><i class="bi bi-check-circle me-1"></i>Attendance complete for today.</div>
                    <?php endif; ?>
                <?php elseif (in_array($dayContext, ['Holiday', 'Weekly Off', 'Leave'], true)): ?>
                    <div class="empty-state"><i class="bi bi-cup-hot ei"></i><p>Enjoy your <?= e($dayContext) ?>!</p></div>
                <?php else: ?>
                    <video id="attVideo" width="280" height="200" class="rounded border bg-dark mb-2" autoplay muted playsinline style="display:none"></video>
                    <canvas id="attCanvas" style="display:none"></canvas>
                    <form method="post" action="<?= url('/attendance/check-in') ?>" id="checkInForm">
                        <?= csrf_field() ?>
                        <input type="hidden" name="lat" id="ci_lat"><input type="hidden" name="lng" id="ci_lng">
                        <input type="hidden" name="photo" id="ci_photo"><input type="hidden" name="face_verified" id="ci_fv" value="0">
                        <input type="hidden" name="method" id="ci_method" value="Office">
                        <div id="geoStatus" class="small text-muted mb-2"><i class="bi bi-geo-alt"></i> Location not captured yet.</div>
                        <?php if ($canField): ?>
                            <div class="form-check form-switch d-inline-block mb-2"><input class="form-check-input" type="checkbox" name="is_field" value="1" id="fieldChk"><label class="form-check-label" for="fieldChk">Field Attendance</label></div>
                            <div id="fieldReason" style="display:none"><input name="reason" class="form-control mb-2" placeholder="Reason for field attendance"></div>
                        <?php endif; ?>
                        <div class="d-flex gap-2 mb-2">
                            <button type="button" class="btn btn-outline-maroon w-100" onclick="captureGeo('ci_lat','ci_lng',geoCb)"><i class="bi bi-geo-alt me-1"></i> Capture GPS</button>
                            <button type="button" class="btn btn-outline-maroon w-100" onclick="document.getElementById('attVideo').style.display='block';startCamera('attVideo')"><i class="bi bi-camera me-1"></i> Face</button>
                        </div>
                        <button class="btn btn-maroon btn-lg w-100" type="submit"><i class="bi bi-box-arrow-in-right me-1"></i> Check In</button>
                    </form>
                <?php endif; ?>

                <?php if ($shift): ?>
                    <hr><div class="small text-muted"><i class="bi bi-clock me-1"></i><?= e($shift['name']) ?>: <?= fmt_date('2000-01-01 ' . $shift['start_time'], 'h:i A') ?> – <?= fmt_date('2000-01-01 ' . $shift['end_time'], 'h:i A') ?> (grace <?= (int) $shift['checkin_grace'] ?>m)</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header"><i class="bi bi-bar-chart me-2 text-maroon"></i>This Month Summary</div>
            <div class="card-body">
                <div class="row g-2 text-center">
                    <?php foreach (['present' => 'Present', 'late' => 'Late', 'half_day' => 'Half', 'absent' => 'Absent', 'leave' => 'Leave', 'weekly_off' => 'Off'] as $k => $l): ?>
                        <div class="col-4"><div class="border rounded py-2"><div class="fw-bold fs-5 text-maroon"><?= (int) $summary[$k] ?></div><div class="small text-muted"><?= $l ?></div></div></div>
                    <?php endforeach; ?>
                </div>
                <div class="d-flex justify-content-between mt-3 small"><span class="text-muted">Paid Days</span><span class="fw-bold"><?= e($summary['paid_days']) ?></span></div>
                <div class="d-flex justify-content-between small"><span class="text-muted">Overtime Hours</span><span class="fw-bold"><?= e($summary['overtime_hours']) ?></span></div>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="card-header">
                <span><i class="bi bi-calendar3 me-2 text-maroon"></i>Attendance Log</span>
                <button class="btn btn-sm btn-outline-maroon" data-bs-toggle="modal" data-bs-target="#corrModal"><i class="bi bi-pencil-square me-1"></i> Request Correction</button>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover table-sm mb-0">
                    <thead><tr><th>Date</th><th>In</th><th>Out</th><th>Hours</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach (array_reverse($records) as $r): ?>
                        <tr>
                            <td><?= fmt_date($r['work_date'], 'd M (D)') ?></td>
                            <td><?= $r['check_in'] ? fmt_date($r['check_in'], 'h:i A') : '—' ?></td>
                            <td><?= $r['check_out'] ? fmt_date($r['check_out'], 'h:i A') : '—' ?></td>
                            <td><?= e($r['working_hours']) ?><?= $r['late_minutes'] ? ' <span class="badge badge-soft badge-warning">+' . (int) $r['late_minutes'] . 'm late</span>' : '' ?></td>
                            <td><?= status_badge($r['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($records)): ?><tr><td colspan="5" class="text-center text-muted py-4">No attendance records this month.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if (!empty($corrections)): ?>
        <div class="card mt-3">
            <div class="card-header"><i class="bi bi-pencil-square me-2 text-maroon"></i>My Correction Requests</div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Date</th><th>Requested</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($corrections as $c): ?>
                        <tr><td><?= fmt_date($c['work_date']) ?></td><td><?= e($c['requested_status']) ?></td><td><?= status_badge($c['status']) ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Correction modal -->
<div class="modal fade" id="corrModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <form method="post" action="<?= url('/attendance/correction') ?>">
        <?= csrf_field() ?>
        <div class="modal-header"><h5 class="modal-title">Request Attendance Correction</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="mb-2"><label class="form-label required">Date</label><input type="date" name="work_date" class="form-control" required></div>
            <div class="mb-2"><label class="form-label">Correct Status</label>
                <select name="requested_status" class="form-select"><option>Present</option><option>Late</option><option>Half Day</option><option>Field Attendance</option><option>Leave</option></select>
            </div>
            <div class="row g-2">
                <div class="col-6"><label class="form-label">Check In</label><input type="datetime-local" name="requested_check_in" class="form-control"></div>
                <div class="col-6"><label class="form-label">Check Out</label><input type="datetime-local" name="requested_check_out" class="form-control"></div>
            </div>
            <div class="mt-2"><label class="form-label required">Reason</label><textarea name="reason" class="form-control" required></textarea></div>
        </div>
        <div class="modal-footer"><button class="btn btn-maroon">Submit Request</button></div>
    </form>
</div></div></div>

<?php ob_start(); ?>
<script>
function geoCb(ok, info) {
    var el = document.getElementById('geoStatus');
    if (ok) { el.innerHTML = '<i class="bi bi-geo-alt-fill text-success"></i> Location captured.'; }
    else { el.innerHTML = '<i class="bi bi-exclamation-triangle text-danger"></i> ' + info; }
}
var fc = document.getElementById('fieldChk');
if (fc) fc.addEventListener('change', function () {
    document.getElementById('fieldReason').style.display = this.checked ? 'block' : 'none';
    document.getElementById('ci_method').value = this.checked ? 'Field' : 'Office';
});
var ciForm = document.getElementById('checkInForm');
if (ciForm) ciForm.addEventListener('submit', function (e) {
    var video = document.getElementById('attVideo');
    if (video && video.style.display !== 'none' && video._stream) {
        snapPhoto('attVideo','attCanvas','ci_photo');
        document.getElementById('ci_fv').value = '1';
    }
});
</script>
<?php $scripts = ob_get_clean(); ?>
