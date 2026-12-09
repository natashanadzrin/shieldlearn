<?php
// Every page starts with:  require __DIR__ . '/../includes/bootstrap.php';
// It sets up error handling, security headers, the session and the CSRF check,
// so the same protection applies to every page without repeating code.
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

require __DIR__ . '/errors.php';
require __DIR__ . '/helpers.php';

if (!is_file(APP_ROOT . '/config.php')) {
    http_response_code(500);
    exit('ShieldLearn is not set up yet. Copy config.sample.php to config.php.');
}
date_default_timezone_set(config('timezone'));

require __DIR__ . '/headers.php';
require __DIR__ . '/db.php';
require __DIR__ . '/session.php';
require __DIR__ . '/audit.php';
require __DIR__ . '/csrf.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/layout.php';
require __DIR__ . '/training.php';
require __DIR__ . '/reports.php';

send_security_headers();
start_secure_session();

// SECURITY: every POST request on every page must carry a valid CSRF token.
// Checking it here means a page cannot forget to do it.
if (is_post()) {
    csrf_verify();
}
