<?php
// Module 3, User management: the SME Administrator adds an employee to their own tenant.
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role([ROLE_SME_ADMIN]);

$values = ['full_name' => '', 'email' => ''];
$errors = [];

if (is_post()) {
    $values = [
        'full_name' => post_string('full_name'),
        'email'     => mb_strtolower(post_string('email')),
    ];
    $password = post_string('password', trim: false);

    $errors = array_filter([
        'full_name' => validate_name($values['full_name'], 'Full name', 120),
        'email'     => validate_email($values['email']),
        'password'  => validate_password($password),
    ]);
    if (!isset($errors['password']) && $password !== post_string('password_confirm', trim: false)) {
        $errors['password_confirm'] = 'The two passwords do not match.';
    }

    if (!$errors) {
        try {
            // SECURITY: the tenant comes from the session and the role is fixed here, so a
            // changed form cannot create an administrator or a user in another tenant.
            query(
                "INSERT INTO `user` (tenant_id, full_name, email, password_hash, role) VALUES (?, ?, ?, ?, 'employee')",
                [current_tenant_id(), $values['full_name'], $values['email'], hash_password($password)]
            );
            audit('user_created', "Employee: {$values['email']}");
            flash('success', "{$values['full_name']} can now log in.");
            redirect('admin/employees.php');
        } catch (PDOException $ex) {
            if (!is_duplicate_error($ex)) {
                throw $ex;
            }
            // Neutral wording: the email may belong to another SME, which is not this SME's business.
            $errors['email'] = 'This email cannot be used. Please enter a different one.';
        }
    }
}

page_start('Add employee', 'employees');
?>
<a class="back-link" href="<?= e(url('admin/employees.php')) ?>"><?= icon('back') ?>All employees</a>
<form class="card form-card" method="post">
    <?= csrf_field() ?>
    <div class="form-section">
        <?php
        form_field('full_name', 'Full name', ['value' => $values['full_name'], 'error' => $errors['full_name'] ?? null, 'maxlength' => 120]);
        form_field('email', 'Email', ['type' => 'email', 'value' => $values['email'], 'error' => $errors['email'] ?? null]);
        form_field('password', 'Password', [
            'type' => 'password', 'autocomplete' => 'new-password', 'maxlength' => 72,
            'hint' => 'At least 8 characters, with letters and numbers.', 'error' => $errors['password'] ?? null,
        ]);
        form_field('password_confirm', 'Confirm password', [
            'type' => 'password', 'autocomplete' => 'new-password', 'maxlength' => 72, 'error' => $errors['password_confirm'] ?? null,
        ]);
        ?>
    </div>
    <div class="form-actions">
        <a class="btn btn-secondary" href="<?= e(url('admin/employees.php')) ?>">Cancel</a>
        <button class="btn btn-primary" type="submit">Add employee</button>
    </div>
</form>
<?php
page_end();
