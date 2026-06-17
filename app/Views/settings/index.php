<?php /** @var array $brand */ /** @var array $attendance */ /** @var array $holidays */ ?>
<ul class="nav nav-pills mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tab-brand"><i class="bi bi-palette me-1"></i> Branding</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-company"><i class="bi bi-building me-1"></i> Company</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-att"><i class="bi bi-clock me-1"></i> Attendance Rules</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-hol"><i class="bi bi-calendar-event me-1"></i> Holidays</button></li>
</ul>

<form method="post" action="<?= url('/settings/branding') ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="tab-content">
        <!-- Branding -->
        <div class="tab-pane fade show active" id="tab-brand">
            <div class="row g-3">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header"><i class="bi bi-palette me-2 text-maroon"></i>Theme Colors</div>
                        <div class="card-body">
                            <div class="row g-3">
                                <?php
                                $colors = [
                                    'primary_color' => 'Primary (Maroon)', 'dark_color' => 'Dark Maroon',
                                    'light_color' => 'Light Maroon', 'accent_color' => 'Accent (Gold)',
                                ];
                                $varMap = ['primary_color' => '--maroon', 'dark_color' => '--maroon-dark', 'light_color' => '--maroon-light', 'accent_color' => '--gold'];
                                foreach ($colors as $key => $label): ?>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label"><?= e($label) ?></label>
                                        <input type="color" name="<?= $key ?>" value="<?= e($brand[$key]) ?>" class="form-control form-control-color w-100" data-css-var="<?= $varMap[$key] ?>">
                                        <input type="text" class="form-control form-control-sm mt-1" value="<?= e($brand[$key]) ?>" readonly>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="alert alert-light border mt-3 mb-0 small"><i class="bi bi-magic me-1 text-gold"></i> Change a color to preview it live across the interface before saving.</div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="card h-100">
                        <div class="card-header"><i class="bi bi-card-image me-2 text-maroon"></i>Logos & Images</div>
                        <div class="card-body">
                            <?php
                            $images = ['logo' => 'Company Logo', 'favicon' => 'Favicon', 'login_background' => 'Login Background', 'salary_slip_logo' => 'Salary Slip Logo', 'authorized_signature' => 'Authorized Signature'];
                            foreach ($images as $key => $label): ?>
                                <div class="mb-3">
                                    <label class="form-label"><?= e($label) ?></label>
                                    <?php if (!empty($brand[$key])): ?>
                                        <div class="mb-1"><img src="<?= e(uploaded($brand[$key])) ?>" style="max-height:40px;border:1px solid var(--border);border-radius:6px;padding:3px"></div>
                                    <?php endif; ?>
                                    <input type="file" name="<?= $key ?>" accept="image/*" class="form-control form-control-sm">
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            <button class="btn btn-maroon mt-3"><i class="bi bi-save me-1"></i> Save Branding</button>
        </div>

        <!-- Company -->
        <div class="tab-pane fade" id="tab-company">
            <div class="card">
                <div class="card-header"><i class="bi bi-building me-2 text-maroon"></i>Company Information</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Company Name</label><input name="company_name" class="form-control" value="<?= e($brand['company_name']) ?>"></div>
                        <div class="col-md-6"><label class="form-label">Website URL</label><input name="website_url" class="form-control" value="<?= e($brand['website_url']) ?>"></div>
                        <div class="col-md-6"><label class="form-label">Phone</label><input name="company_phone" class="form-control" value="<?= e($brand['company_phone']) ?>"></div>
                        <div class="col-md-6"><label class="form-label">Email</label><input name="company_email" class="form-control" value="<?= e($brand['company_email']) ?>"></div>
                        <div class="col-12"><label class="form-label">Address</label><textarea name="company_address" class="form-control" rows="2"><?= e($brand['company_address']) ?></textarea></div>
                        <div class="col-md-4"><label class="form-label">GST Number</label><input name="gst_number" class="form-control" value="<?= e($brand['gst_number']) ?>"></div>
                        <div class="col-md-4"><label class="form-label">RERA Number</label><input name="rera_number" class="form-control" value="<?= e($brand['rera_number']) ?>"></div>
                        <div class="col-md-4"><label class="form-label">Currency Symbol</label><input name="currency_symbol" class="form-control" value="<?= e($brand['currency_symbol']) ?>"></div>
                        <div class="col-12"><label class="form-label">Salary Slip Footer</label><textarea name="salary_slip_footer" class="form-control" rows="2"><?= e($brand['salary_slip_footer']) ?></textarea></div>
                        <div class="col-md-6"><label class="form-label">Email Branding (footer text)</label><input name="email_branding" class="form-control" value="<?= e($brand['email_branding']) ?>"></div>
                        <div class="col-md-6"><label class="form-label">WhatsApp Branding (signature)</label><input name="whatsapp_branding" class="form-control" value="<?= e($brand['whatsapp_branding']) ?>"></div>
                    </div>
                    <button class="btn btn-maroon mt-3"><i class="bi bi-save me-1"></i> Save Company Info</button>
                </div>
            </div>
        </div>
    </div>
</form>

<!-- Attendance Rules -->
<div class="tab-content">
    <div class="tab-pane fade" id="tab-att">
        <form method="post" action="<?= url('/settings/attendance') ?>">
            <?= csrf_field() ?>
            <div class="card">
                <div class="card-header"><i class="bi bi-clock me-2 text-maroon"></i>Attendance & Payroll Rules</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4"><label class="form-label">Grace Time (minutes)</label><input type="number" name="att_grace_minutes" class="form-control" value="<?= e($attendance['att_grace_minutes']) ?>"></div>
                        <div class="col-md-4"><label class="form-label">Max Late Allowed / Month</label><input type="number" name="att_max_late_per_month" class="form-control" value="<?= e($attendance['att_max_late_per_month']) ?>"></div>
                        <div class="col-md-4"><label class="form-label">Late Count → Half Day After</label><input type="number" name="att_auto_halfday_after_late" class="form-control" value="<?= e($attendance['att_auto_halfday_after_late']) ?>"></div>
                        <div class="col-md-4"><label class="form-label">Min Full-Day Hours</label><input type="number" step="0.5" name="att_min_full_day_hours" class="form-control" value="<?= e($attendance['att_min_full_day_hours']) ?>"></div>
                        <div class="col-md-4"><label class="form-label">Min Half-Day Hours</label><input type="number" step="0.5" name="att_min_half_day_hours" class="form-control" value="<?= e($attendance['att_min_half_day_hours']) ?>"></div>
                        <div class="col-md-4"><label class="form-label">Overtime Rate (x)</label><input type="number" step="0.1" name="att_overtime_rate" class="form-control" value="<?= e($attendance['att_overtime_rate']) ?>"></div>
                        <div class="col-md-4">
                            <label class="form-label">Auto-mark Absent (no check-in)</label>
                            <select name="att_auto_absent" class="form-select">
                                <option value="1" <?= $attendance['att_auto_absent'] == '1' ? 'selected' : '' ?>>Enabled</option>
                                <option value="0" <?= $attendance['att_auto_absent'] == '0' ? 'selected' : '' ?>>Disabled</option>
                            </select>
                        </div>
                    </div>
                    <button class="btn btn-maroon mt-3"><i class="bi bi-save me-1"></i> Save Rules</button>
                </div>
            </div>
        </form>
    </div>

    <!-- Holidays -->
    <div class="tab-pane fade" id="tab-hol">
        <div class="row g-3">
            <div class="col-lg-7">
                <div class="card">
                    <div class="card-header"><i class="bi bi-calendar-event me-2 text-maroon"></i>Holiday Calendar <?= date('Y') ?></div>
                    <div class="card-body p-0">
                        <table class="table mb-0">
                            <thead><tr><th>Date</th><th>Title</th><th>Type</th></tr></thead>
                            <tbody>
                            <?php foreach ($holidays as $h): ?>
                                <tr><td><?= fmt_date($h['holiday_date']) ?></td><td><?= e($h['title']) ?></td><td><?= status_badge($h['type']) ?></td></tr>
                            <?php endforeach; ?>
                            <?php if (empty($holidays)): ?><tr><td colspan="3" class="text-center text-muted py-3">No holidays added.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card">
                    <div class="card-header"><i class="bi bi-plus-circle me-2 text-maroon"></i>Add Holiday</div>
                    <div class="card-body">
                        <form method="post" action="<?= url('/settings/holidays') ?>">
                            <?= csrf_field() ?>
                            <div class="mb-2"><label class="form-label">Title</label><input name="title" class="form-control" required></div>
                            <div class="mb-2"><label class="form-label">Date</label><input type="date" name="holiday_date" class="form-control" required></div>
                            <div class="mb-2"><label class="form-label">Type</label>
                                <select name="type" class="form-select"><option>Public</option><option>Optional</option><option>Company</option></select>
                            </div>
                            <button class="btn btn-maroon w-100"><i class="bi bi-plus-lg me-1"></i> Add Holiday</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
