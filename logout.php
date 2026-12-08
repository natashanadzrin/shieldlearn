<?php
// Logout is a POST form with a CSRF token, so another website cannot log a user out.
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

if (is_post() && isset($_SESSION['user_id'])) {
    audit('logout', 'User logged out');
    destroy_session();
    redirect('login.php?m=logout');
}
redirect('index.php');
