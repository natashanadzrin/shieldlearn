<?php
// Module 1, Tenant management: register a new SME together with its first SME Administrator.
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role([ROLE_PLATFORM_ADMIN]);

$values = ['name' => '', 'full_name' => '', 'email' => ''];
$errors = [];

if (is_post()) {
    $values = [
        'name'      => post_string('name'),
        'full_name' => post_string('full_name'),
        'email'     => mb_strtolower(post_string('email')),
    ];
    $password = post_string('password', trim: false);

    $errors = array_filter([
        'name'      => validate_name($values['name'], 'SME name', 150),
        'full_name' => validate_name($values['full_name'], 'Full name', 120),
        'email'     => validate_email($values['email']),
        'password'  => validate_password($password),
    ]);
    if (!isset($errors['password']) && $password !== post_string('password_confirm', trim: false)) {
        $errors['password_confirm'] = 'The two passwords do not match.';
    }
    if (!isset($errors['name']) && query('SELECT 1 FROM tenant WHERE name = ?', [$values['name']])->fetch()) {
        $errors['name'] = 'An SME with this name is already registered.';
    }
    if (!isset($errors['email']) && query('SELECT 1 FROM `user` WHERE email = ?', [$values['email']])->fetch()) {
        $errors['email'] = 'This email already has an account.';
    }

    if (!$errors) {
        $pdo = db();
        // Transaction: either the SME and its administrator are both saved, or neither is.
        $pdo->beginTransaction();
        try {
            query('INSERT INTO tenant (name) VALUES (?)', [$values['name']]);
            $tenantId = (int) $pdo->lastInsertId();
            query(
                "INSERT INTO `user` (tenant_id, full_name, email, password_hash, role) VALUES (?, ?, ?, ?, 'sme_admin')",
                [$tenantId, $values['full_name'], $values['email'], hash_password($password)]
            );
            audit('tenant_created', "SME: {$values['name']}");
            audit('user_created', "SME Administrator {$values['email']} for {$values['name']}");
            $pdo->commit();
            flash('success', "{$values['name']} is registered. {$values['email']} can now log in.");
            redirect('platform/tenants.php');
        } catch (PDOException $ex) {
            $pdo->rollBack();
            if (!is_duplicate_error($ex)) {
                throw $ex;
            }
            $errors['name'] = 'This SME name or email was just registered by someone else.';
        }
    }
}

page_start('Register SME', 'tenants');
?>
<a class="back-link" href="<?= e(url('platform/tenants.php')) ?>"><?= icon('back') ?>All SMEs</a>
<form class="card form-card" method="post">
    <?= csrf_field() ?>
    <fieldset>
        <legend>Company</legend>
        <?php form_field('name', 'SME name', ['value' => $values['name'], 'error' => $errors['name'] ?? null, 'maxlength' => 150]); ?>
    </fieldset>
    <fieldset>
        <legend>SME Administrator</legend>
        <p class="muted">This person will manage the SME's employees and training.</p>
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
    </fieldset>
    <div class="form-actions">
        <a class="btn btn-secondary" href="<?= e(url('platform/tenants.php')) ?>">Cancel</a>
        <button class="btn btn-primary" type="submit">Register SME</button>
    </div>
</form>
<?php
page_end();
