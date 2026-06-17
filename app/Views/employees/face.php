<?php /** @var array $employee */ /** @var array|null $template */ /** @var array $logs */ ?>
<div class="mb-3"><a href="<?= url('/employees/' . $employee['id']) ?>" class="btn btn-sm btn-light"><i class="bi bi-arrow-left me-1"></i> Back to Employee</a></div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><i class="bi bi-camera me-2 text-maroon"></i>Capture Face — <?= e($employee['full_name']) ?></div>
            <div class="card-body text-center">
                <div class="alert alert-light border small text-start"><i class="bi bi-shield-lock me-1 text-gold"></i> The captured image is converted into a secured, non-reversible biometric template. Raw facial data is never exposed to normal users and all actions are logged.</div>
                <video id="faceVideo" width="320" height="240" class="rounded border bg-dark" autoplay muted playsinline></video>
                <canvas id="faceCanvas" style="display:none"></canvas>
                <img id="facePreview" style="display:none;max-height:240px" class="rounded border mt-2">
                <div class="mt-3 d-flex gap-2 justify-content-center">
                    <button type="button" class="btn btn-outline-maroon" onclick="startCamera('faceVideo')"><i class="bi bi-camera-video me-1"></i> Start Camera</button>
                    <button type="button" class="btn btn-gold" onclick="snapPhoto('faceVideo','faceCanvas','faceInput','facePreview')"><i class="bi bi-camera me-1"></i> Capture</button>
                </div>
                <form method="post" action="<?= url('/employees/' . $employee['id'] . '/face/enroll') ?>" class="mt-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="face_image" id="faceInput">
                    <button class="btn btn-maroon w-100"><i class="bi bi-check2-circle me-1"></i> <?= $template ? 'Re-Enroll Face' : 'Enroll Face' ?></button>
                </form>
                <?php if ($template): ?>
                    <form method="post" action="<?= url('/employees/' . $employee['id'] . '/face/reset') ?>" class="mt-2" data-confirm="Reset face data for this employee?">
                        <?= csrf_field() ?>
                        <button class="btn btn-outline-danger btn-sm w-100"><i class="bi bi-arrow-counterclockwise me-1"></i> Reset Face Data</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-clipboard-data me-2 text-maroon"></i>Verification & Enrollment Logs</div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Action</th><th>Result</th><th>By</th><th>When</th></tr></thead>
                    <tbody>
                    <?php foreach ($logs as $l): ?>
                        <tr><td><span class="badge badge-soft badge-info"><?= e(ucfirst($l['action'])) ?></span></td><td><?= e($l['result']) ?></td><td class="small"><?= e($l['performed_by_name'] ?? '—') ?></td><td class="small text-muted"><?= fmt_datetime($l['created_at']) ?></td></tr>
                    <?php endforeach; ?>
                    <?php if (empty($logs)): ?><tr><td colspan="4" class="text-center text-muted py-3">No face activity yet.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
