<?php /** @var array $employees */ /** @var array $departments */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <input type="text" id="empSearch" class="form-control" style="max-width:300px" placeholder="Search employees…" onkeyup="filterTable('empSearch','empTable')">
    <?php if (can('employees.create')): ?>
        <a href="<?= url('/employees/create') ?>" class="btn btn-maroon"><i class="bi bi-person-plus me-1"></i> Add Employee</a>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover mb-0" id="empTable">
            <thead><tr><th>Employee</th><th>Department</th><th>Designation</th><th>Shift</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($employees as $e): ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <?php if (!empty($e['photo'])): ?>
                                <img src="<?= e(uploaded($e['photo'])) ?>" class="avatar-circle" style="object-fit:cover">
                            <?php else: ?>
                                <span class="avatar-circle"><?= e(initials($e['full_name'])) ?></span>
                            <?php endif; ?>
                            <div>
                                <a href="<?= url('/employees/' . $e['id']) ?>" class="fw-semibold"><?= e($e['full_name']) ?></a>
                                <div class="small text-muted"><?= e($e['employee_code']) ?> &middot; <?= e($e['mobile']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td><?= e($e['department_name'] ?? '—') ?></td>
                    <td><?= e($e['designation'] ?? '—') ?></td>
                    <td class="small"><?= e($e['shift_name'] ?? '—') ?></td>
                    <td><?= status_badge($e['employment_status']) ?></td>
                    <td class="text-end">
                        <a href="<?= url('/employees/' . $e['id']) ?>" class="btn btn-sm btn-light"><i class="bi bi-eye"></i></a>
                        <?php if (can('employees.edit')): ?><a href="<?= url('/employees/' . $e['id'] . '/edit') ?>" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($employees)): ?>
                <tr><td colspan="6"><div class="empty-state"><i class="bi bi-people ei"></i><p>No employees found.</p></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php ob_start(); ?>
<script>
function filterTable(inputId, tableId) {
    var q = document.getElementById(inputId).value.toLowerCase();
    document.querySelectorAll('#' + tableId + ' tbody tr').forEach(function (row) {
        row.style.display = row.innerText.toLowerCase().indexOf(q) > -1 ? '' : 'none';
    });
}
</script>
<?php $scripts = ob_get_clean(); ?>
