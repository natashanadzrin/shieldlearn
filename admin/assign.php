<?php
// Module 4, Training modules: assign one module to employees of the administrator's tenant.
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role([ROLE_SME_ADMIN]);

$module = require_module($_GET['id'] ?? null);
if ($module['question_count'] === 0) {
    show_error_page(404); // not published yet
}

// Only this tenant's active employees, with their assignment if they already have one.
$employees = query(
    "SELECT u.user_id, u.full_name, u.email, a.assignment_id, a.due_date
     FROM `user` u
     LEFT JOIN assignment a ON a.user_id = u.user_id AND a.module_id = ? AND a.tenant_id = u.tenant_id
     WHERE u.tenant_id = ? AND u.role = 'employee' AND u.status = 'active' ORDER BY u.full_name",
    [$module['module_id'], current_tenant_id()]
)->fetchAll();
$own = array_column($employees, null, 'user_id');

$chosen = [];
$dueDate = '';
$errors = [];

if (is_post()) {
    $posted = is_array($_POST['employees'] ?? null) ? $_POST['employees'] : [];
    foreach ($posted as $value) {
        $id = positive_int($value);
        // SECURITY (tenant separation): the ids come from the browser and can be changed.
        // Each one must be in the list we loaded for the session's own tenant.
        if ($id === null || !isset($own[$id])) {
            deny_access('Tried to assign training to user id ' . ($id ?? 'invalid') . ', who is not an active employee of their tenant');
        }
        $chosen[$id] = $id;
    }
    if (!$chosen) {
        $errors['employees'] = 'Choose at least one employee.';
    }

    $dueDate = post_string('due_date');
    if ($dueDate !== '') {
        $date = DateTime::createFromFormat('!Y-m-d', $dueDate);
        if (!$date || $date->format('Y-m-d') !== $dueDate) {
            $errors['due_date'] = 'Enter a valid date.';
        } elseif ($dueDate < date('Y-m-d')) {
            $errors['due_date'] = 'The due date cannot be in the past.';
        }
    }

    if (!$errors) {
        $pdo = db();
        $count = 0;
        $pdo->beginTransaction();
        foreach ($chosen as $id) {
            // If the employee already has this module, nothing is changed.
            $added = query(
                'INSERT INTO assignment (tenant_id, module_id, user_id, assigned_date, due_date)
                 VALUES (?, ?, ?, NOW(), ?) ON DUPLICATE KEY UPDATE assignment_id = assignment_id',
                [current_tenant_id(), $module['module_id'], $id, $dueDate === '' ? null : $dueDate]
            )->rowCount();
            if ($added) {
                $count++;
                audit('module_assigned', "{$module['title']} to {$own[$id]['email']}");
            }
        }
        $pdo->commit();
        flash('success', $module['title'] . ' assigned to ' . ($count === 1 ? '1 employee.' : "$count employees."));
        redirect('admin/training.php');
    }
}

$available = array_filter($employees, fn (array $employee): bool => $employee['assignment_id'] === null);
page_start('Assign module', 'training', $module['title']);
?>
<a class="back-link" href="<?= e(url('admin/training.php')) ?>"><?= icon('back') ?>All modules</a>
<?php if (!$employees): ?>
    <section class="card">
        <div class="empty">
            <?= icon('users') ?>
            <h2>No active employees</h2>
            <p>Add an employee first, then assign this module.</p>
            <a class="btn btn-primary" href="<?= e(url('admin/employee_create.php')) ?>">Add employee</a>
        </div>
    </section>
<?php else: ?>
    <form class="card form-card" method="post">
        <?= csrf_field() ?>
        <fieldset<?= isset($errors['employees']) ? ' aria-describedby="employees-error"' : '' ?>>
            <legend>Employees</legend>
            <?php if (isset($errors['employees'])): ?><p class="field-error" id="employees-error"><?= e($errors['employees']) ?></p><?php endif; ?>
            <div class="check-list">
                <?php if (count($available) > 1): ?>
                    <label class="check check-all"><input type="checkbox" data-check-all><span>Select all</span></label>
                <?php endif; ?>
                <?php foreach ($employees as $employee): $assigned = $employee['assignment_id'] !== null; ?>
                    <label class="check<?= $assigned ? ' is-disabled' : '' ?>">
                        <input type="checkbox" name="employees[]" value="<?= e($employee['user_id']) ?>"<?= $assigned ? ' disabled' : '' ?><?= isset($chosen[$employee['user_id']]) ? ' checked' : '' ?>>
                        <span>
                            <strong><?= e($employee['full_name']) ?></strong>
                            <span class="muted"><?= e($employee['email']) ?></span>
                        </span>
                        <?php if ($assigned): ?>
                            <span class="check-note">Already assigned<?= $employee['due_date'] !== null ? ', due ' . e(format_date($employee['due_date'])) : '' ?></span>
                        <?php endif; ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <?php if ($available): ?>
            <div class="form-section form-section-narrow">
                <?php form_field('due_date', 'Due date', ['type' => 'date', 'required' => false, 'value' => $dueDate, 'min' => date('Y-m-d'), 'error' => $errors['due_date'] ?? null]); ?>
            </div>
            <div class="form-actions">
                <a class="btn btn-secondary" href="<?= e(url('admin/training.php')) ?>">Cancel</a>
                <button class="btn btn-primary" type="submit">Assign module</button>
            </div>
        <?php endif; ?>
    </form>
<?php endif; ?>
<?php
page_end();
