<?php
// Sends each user to their own start page (or to the login page).
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$user = require_login();
redirect(home_page($user['role']));
