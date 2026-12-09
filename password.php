<?php
// Change my password: for every role, on their own account only.
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$user = require_login();

$errors = [];

if (is_post()) {
    $current = post_string('current_password', trim: false);
    $new     = post_string('password', trim: false);

    $errors = array_filter([
        'current_password' => $current === '' ? 'Enter your current password.' : null,
        'password'         => validate_password($new),
    ]);
    if (!isset($errors['password']) && $new !== post_string('password_confirm', trim: false)) {
        $errors['password_confirm'] = 'The two passwords do not match.';
    }
    if (!isset($errors['password']) && $new === $current) {
        $errors['password'] = 'Choose a password that is different from your current one.';
    }

    // The current password is only checked once the new one is acceptable, so a typo in the
    // new password does not cost one of the 5 tries. A wrong try may lock the account.
    if (!$errors && !check_current_password($current)) {
        $errors['current_password'] = 'Your current password is not correct.';
    }

    if (!$errors) {
        $hash = hash_password($new);
        // Only the logged-in user's own row: the id comes from the session, never the form.
        query(
            'UPDATE `user` SET password_hash = ?, failed_attempts = 0, locked_until = NULL WHERE user_id = ?',
            [$hash, $user['user_id']]
        );

        // SECURITY: a new session id after the change, and a new CSRF token. The session
        // keeps working because it gets the new password's fingerprint. Sessions on other
        // devices still hold the old fingerprint, so they end at their next click
        // (see require_login() in includes/auth.php).
        session_regenerate_id(true);
        $_SESSION['password_mark'] = password_mark($hash);
        unset($_SESSION['csrf_token']);

        audit('password_changed', 'Changed own password');
        flash('success', 'Your password has been changed. Any other device you were logged in on has been logged out.');
        redirect(home_page($user['role']));
    }
}

page_start('Change password', 'password', 'For your own account');
?>
<form class="card form-card" method="post" action="<?= e(url('password.php')) ?>" data-submit-once>
    <?= csrf_field() ?>
    <div class="form-section">
        <?php
        form_field('current_password', 'Current password', [
            'type' => 'password', 'autocomplete' => 'current-password', 'maxlength' => 72,
            'autofocus' => true, 'error' => $errors['current_password'] ?? null,
        ]);
        form_field('password', 'New password', [
            'type' => 'password', 'autocomplete' => 'new-password', 'maxlength' => 72,
            'hint' => 'At least 8 characters, with letters and numbers. Avoid common passwords.',
            'error' => $errors['password'] ?? null,
        ]);
        form_field('password_confirm', 'Confirm new password', [
            'type' => 'password', 'autocomplete' => 'new-password', 'maxlength' => 72,
            'error' => $errors['password_confirm'] ?? null,
        ]);
        ?>
    </div>
    <div class="form-actions">
        <a class="btn btn-secondary" href="<?= e(url(home_page($user['role']))) ?>">Cancel</a>
        <button class="btn btn-primary" type="submit">Change password</button>
    </div>
</form>
<?php
page_end();
