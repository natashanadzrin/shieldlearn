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

    if ($action === 'unlock') {
        // Ends a lockout early (after 5 wrong passwords) without changing the password.
        $changed = query(
            "UPDATE `user` SET failed_attempts = 0, locked_until = NULL
             WHERE user_id = ? AND tenant_id = ? AND role = 'employee' AND locked_until > NOW()",
            [$employee['user_id'], current_tenant_id()]
        )->rowCount();
        if ($changed) {
            audit('user_unlocked', "Employee: {$employee['email']}");
            flash('success', $employee['full_name'] . ' can log in again.');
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
$lastLogin = query(
    "SELECT MAX(created_at) FROM audit_log WHERE user_id = ? AND tenant_id = ? AND action = 'login_success'",
    [$employee['user_id'], current_tenant_id()]
)->fetchColumn();
// Module 6: this employee's progress. require_own_employee() above has already checked
// that they belong to this tenant; the queries check the tenant again.
$modules  = employee_modules($employee['user_id']);
$attempts = employee_attempts($employee['user_id']);
page_start($employee['full_name'], 'employees');
?>
<a class="back-link" href="<?= e(url('admin/employees.php')) ?>"><?= icon('back') ?>All employees</a>
<div class="stack">
    <section class="card">
        <div class="card-header">
            <h2>Account</h2>
            <span><?= status_badge($employee['status']) ?><?= $employee['locked_until'] !== null ? ' ' . status_badge('locked') : '' ?></span>
        </div>
        <?php if ($employee['locked_until'] !== null): ?>
            <div class="notice notice-warning">
                <?= icon('lock') ?>
                <p>Locked after too many wrong passwords, until <?= e(date('g:i a', strtotime($employee['locked_until']))) ?>.</p>
                <form method="post" action="<?= e(url($self)) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="unlock">
                    <button class="btn btn-small btn-secondary" type="submit">Unlock account</button>
                </form>
            </div>
        <?php endif; ?>
        <dl class="details">
            <div><dt>Full name</dt><dd><?= e($employee['full_name']) ?></dd></div>
            <div><dt>Email</dt><dd><?= e($employee['email']) ?></dd></div>
            <div><dt>Added</dt><dd><?= e(format_date($employee['created_at'])) ?></dd></div>
            <div><dt>Last login</dt><dd><?= $lastLogin ? e(format_date_time($lastLogin)) : 'Never' ?></dd></div>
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

    <section class="card">
        <div class="card-header">
            <h2>Training progress</h2>
            <?php if ($isActive): ?><a class="btn btn-secondary" href="<?= e(url('admin/training.php')) ?>"><?= icon('play') ?>Assign training</a><?php endif; ?>
        </div>
        <?php if (!$modules): ?>
            <div class="empty">
                <?= icon('book') ?>
                <h3>No modules assigned yet</h3>
                <p>Assign a training module to follow this employee's progress.</p>
            </div>
        <?php else: module_progress_table($modules); endif; ?>
    </section>

    <?php if ($attempts): ?>
        <section class="card">
            <div class="card-header"><h2>Quiz attempts</h2></div>
            <?php attempts_table($attempts, false); ?>
        </section>
    <?php endif; ?>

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
