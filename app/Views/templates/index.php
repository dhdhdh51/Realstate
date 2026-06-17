<?php /** @var array $templates */ /** @var bool $canManage */ ?>
<?php if ($canManage): ?>
<div class="d-flex justify-content-end mb-3"><button class="btn btn-maroon" data-bs-toggle="modal" data-bs-target="#addTpl"><i class="bi bi-plus-lg me-1"></i> New Template</button></div>
<?php endif; ?>
<div class="row g-3">
    <?php foreach ($templates as $t):
        $icon = ['whatsapp' => 'whatsapp text-success', 'email' => 'envelope text-info', 'sms' => 'chat-dots text-maroon'][$t['channel']] ?? 'chat'; ?>
        <div class="col-md-6 col-xl-4">
            <div class="card h-100"><div class="card-body">
                <div class="d-flex justify-content-between">
                    <h6 class="fw-bold"><i class="bi bi-<?= $icon ?> me-1"></i><?= e($t['name']) ?></h6>
                    <?php if ($canManage): ?><button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#tpl<?= $t['id'] ?>"><i class="bi bi-pencil"></i></button><?php endif; ?>
                </div>
                <div class="mb-2"><span class="badge badge-soft badge-secondary"><?= ucfirst($t['channel']) ?></span> <span class="badge badge-soft badge-info"><?= e($t['category'] ?? 'General') ?></span></div>
                <?php if ($t['subject']): ?><div class="small fw-semibold"><?= e($t['subject']) ?></div><?php endif; ?>
                <p class="small text-muted mb-0"><?= e($t['body']) ?></p>
            </div></div>
        </div>
        <?php if ($canManage): ?>
        <div class="modal fade" id="tpl<?= $t['id'] ?>" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
            <form method="post" action="<?= url('/templates/' . $t['id']) ?>">
                <?= csrf_field() ?>
                <div class="modal-header"><h5 class="modal-title">Edit Template</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-2"><label class="form-label">Name</label><input name="name" class="form-control" value="<?= e($t['name']) ?>"></div>
                    <div class="row g-2"><div class="col-6"><label class="form-label">Channel</label><select name="channel" class="form-select"><?php foreach (['whatsapp', 'email', 'sms'] as $c): ?><option <?= $t['channel'] === $c ? 'selected' : '' ?>><?= $c ?></option><?php endforeach; ?></select></div><div class="col-6"><label class="form-label">Category</label><input name="category" class="form-control" value="<?= e($t['category']) ?>"></div></div>
                    <div class="mb-2 mt-2"><label class="form-label">Subject (email)</label><input name="subject" class="form-control" value="<?= e($t['subject']) ?>"></div>
                    <div class="mb-2"><label class="form-label">Body</label><textarea name="body" class="form-control" rows="4"><?= e($t['body']) ?></textarea><small class="text-muted">Placeholders: {name}, {company}, {project}, {date}, {booking_code}</small></div>
                </div>
                <div class="modal-footer">
                    <form method="post" action="<?= url('/templates/' . $t['id'] . '/delete') ?>" data-confirm="Delete template?" class="me-auto"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger">Delete</button></form>
                    <button class="btn btn-maroon">Save</button>
                </div>
            </form>
        </div></div></div>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php if (empty($templates)): ?><div class="col-12"><div class="empty-state"><i class="bi bi-chat-square-text ei"></i><p>No templates yet.</p></div></div><?php endif; ?>
</div>

<?php if ($canManage): ?>
<div class="modal fade" id="addTpl" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <form method="post" action="<?= url('/templates') ?>">
        <?= csrf_field() ?>
        <div class="modal-header"><h5 class="modal-title">New Template</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="mb-2"><label class="form-label required">Name</label><input name="name" class="form-control" required></div>
            <div class="row g-2"><div class="col-6"><label class="form-label">Channel</label><select name="channel" class="form-select"><option>whatsapp</option><option>email</option><option>sms</option></select></div><div class="col-6"><label class="form-label">Category</label><input name="category" class="form-control"></div></div>
            <div class="mb-2 mt-2"><label class="form-label">Subject (email)</label><input name="subject" class="form-control"></div>
            <div class="mb-2"><label class="form-label">Body</label><textarea name="body" class="form-control" rows="4" required></textarea><small class="text-muted">Placeholders: {name}, {company}, {project}, {date}, {booking_code}</small></div>
        </div>
        <div class="modal-footer"><button class="btn btn-maroon">Create</button></div>
    </form>
</div></div></div>
<?php endif; ?>
