<?php
// Module 3, User management: view one employee, disable/enable the account, reset the password.
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role([ROLE_SME_ADMIN]);

// Refuses any employee who is not in this administrator's tenant, for GET and POST alike.
$employee = require_own_employee($_GET['id'] ?? null);
$self = 'admin/employee_view.php?id=' . $employee['user_id'];
$errors = [];

if (is_post()) {
    $action = post_string('action');

    if ($action === 'disable' || $action === 'enable') {
        $newStatus = $action === 'disable' ? 'disabled' : 'active';
        $changed = query(
            "UPDATE `user` SET status = ? WHERE user_id = ? AND tenant_id = ? AND role = 'employee' AND status <> ?",
            [$newStatus, $employee['user_id'], current_tenant_id(), $newStatus]
        )->rowCount();
        if ($changed) {
            audit($action === 'disable' ? 'user_disabled' : 'user_enabled', "Employee: {$employee['email']}");
            flash('success', $employee['full_name'] . ($action === 'disable' ? ' can no longer log in.' : ' can log in again.'));
        }
        redirect($self);
    }

    if ($action === 'reset_password') {
        $password = post_string('password', trim: false);
        $errors = array_filter(['password' => validate_password($password)]);
        if (!$errors && $password !== post_string('password_confirm', trim: false)) {
            $errors['password_confirm'] = 'The two passwords do not match.';
        }
        if (!$errors) {
            // A reset also unlocks the account. Any session opened with the old password
            // ends at its next click (see password_mark() in includes/auth.php).
            query(
                "UPDATE `user` SET password_hash = ?, failed_attempts = 0, locked_until = NULL
                 WHERE user_id = ? AND tenant_id = ? AND role = 'employee'",
                [hash_password($password), $employee['user_id'], current_tenant_id()]
            );
            audit('password_reset', "Employee: {$employee['email']}");
            flash('success', "Password reset. Give {$employee['full_name']} the new password privately.");
            redirect($self);
        }
    }
}

$isActive = $employee['status'] === 'active';
page_start($employee['full_name'], 'employees');
?>
<a class="back-link" href="<?= e(url('admin/employees.php')) ?>"><?= icon('back') ?>All employees</a>
<div class="stack">
    <section class="card">
        <div class="card-header"><h2>Account</h2><?= status_badge($employee['status']) ?></div>
        <dl class="details">
            <div><dt>Full name</dt><dd><?= e($employee['full_name']) ?></dd></div>
            <div><dt>Email</dt><dd><?= e($employee['email']) ?></dd></div>
            <div><dt>Added</dt><dd><?= e(format_date($employee['created_at'])) ?></dd></div>
        </dl>
        <form class="form-actions" method="post" action="<?= e(url($self)) ?>"
            data-confirm-title="<?= $isActive ? 'Disable' : 'Enable' ?> <?= e($employee['full_name']) ?>?"
            data-confirm-text="<?= $isActive
                ? 'This employee is logged out and cannot log in until you enable the account again. Their results are kept.'
                : 'This employee will be able to log in again.' ?>"
            data-confirm-label="<?= $isActive ? 'Disable account' : 'Enable account' ?>"
            data-confirm-style="<?= $isActive ? 'btn-danger' : 'btn-primary' ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $isActive ? 'disable' : 'enable' ?>">
            <button class="btn <?= $isActive ? 'btn-danger-outline' : 'btn-secondary' ?>" type="submit"><?= $isActive ? 'Disable account' : 'Enable account' ?></button>
        </form>
    </section>

    <form class="card" method="post" action="<?= e(url($self)) ?>">
        <div class="card-header"><h2>Reset password</h2></div>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="reset_password">
        <div class="form-section form-section-narrow">
            <?php
            form_field('password', 'New password', [
                'type' => 'password', 'autocomplete' => 'new-password', 'maxlength' => 72,
                'hint' => 'At least 8 characters, with letters and numbers.', 'error' => $errors['password'] ?? null,
            ]);
            form_field('password_confirm', 'Confirm new password', [
                'type' => 'password', 'autocomplete' => 'new-password', 'maxlength' => 72, 'error' => $errors['password_confirm'] ?? null,
            ]);
            ?>
        </div>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Reset password</button></div>
    </form>
</div>
<?php
page_end();
