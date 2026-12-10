<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

if (isset($_SESSION['user_id'])) {
    redirect('index.php');
}

$email = '';
$error = null;

if (is_post()) {
    $email = mb_strtolower(post_string('email'));
    $result = attempt_login($email, post_string('password', trim: false));
    if ($result === 'ok') {
        redirect('index.php');
    }
    $error = match ($result) {
        'disabled'  => 'Your account is disabled. Please contact your administrator.',
        'suspended' => 'Your organisation\'s access is suspended. Please contact ShieldLearn.',
        'invalid'   => 'Invalid email or password.', // same text for every failure, on purpose
        'throttled' => 'Too many failed logins from your network. Please wait ' . LOCKOUT_MINUTES . ' minutes and try again.',
    };
}

// The URL only selects one of these fixed messages. Its text is never printed.
$notice = match ($_GET['m'] ?? '') {
    'timeout' => 'You were logged out after 30 minutes without activity.',
    'logout'  => 'You have logged out.',
    'ended'   => 'Your session has ended. Please log in again.',
    'locked'  => 'Your account is locked for ' . LOCKOUT_MINUTES . ' minutes after too many wrong passwords.',
    default   => null,
};

guest_start('Log in', true);
?>
<h1>Log in</h1>
<p class="muted">Short lessons that help your team spot cyber threats.</p>

<?php if ($error !== null): ?>
    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
<?php elseif ($notice !== null): ?>
    <div class="alert alert-info" role="status"><?= e($notice) ?></div>
<?php endif; ?>

<form method="post" action="<?= e(url('login.php')) ?>">
    <?= csrf_field() ?>
    <?php
    form_field('email', 'Email', ['type' => 'email', 'value' => $email, 'autocomplete' => 'username', 'autofocus' => $email === '']);
    form_field('password', 'Password', ['type' => 'password', 'autocomplete' => 'current-password', 'autofocus' => $email !== '']);
    ?>
    <button class="btn btn-primary btn-block" type="submit">Log in</button>
</form>
<p class="guest-note">After 5 failed attempts, an account is locked for 15 minutes.</p>
<?php
guest_end(true);
