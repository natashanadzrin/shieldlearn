<?php
// SECURITY: errors go to storage/logs/app.log. Visitors only ever see a friendly
// page, because stack traces and SQL would help an attacker map the system.
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', APP_ROOT . '/storage/logs/app.log');
ini_set('zend.exception_ignore_args', '1'); // keep passwords out of logged stack traces

// Hold page output until the end, so a half-finished page can be replaced by the error page.
ob_start();

// Turn PHP warnings into exceptions so that no problem is silently ignored.
set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(function (Throwable $ex): void {
    error_log((string) $ex);
    show_error_page(500);
});

register_shutdown_function(function (): void {
    $fatal = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR];
    $last = error_get_last();
    if ($last !== null && in_array($last['type'], $fatal, true)) {
        show_error_page(500);
    }
});

/** Stop the request and show a friendly error page. */
function show_error_page(int $code, ?string $title = null, ?string $message = null): never
{
    $defaults = [
        403 => ['Access denied', 'You do not have permission to open this page.'],
        404 => ['Page not found', 'The page you are looking for does not exist or has moved.'],
        500 => ['Something went wrong', 'The problem has been recorded. Please try again in a moment.'],
    ];
    $title   ??= $defaults[$code][0] ?? $defaults[500][0];
    $message ??= $defaults[$code][1] ?? $defaults[500][1];

    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code($code);
    }
    if (!function_exists('guest_start')) { // the error happened before the layout was loaded
        exit(htmlspecialchars($title . '. ' . $message, ENT_QUOTES, 'UTF-8'));
    }
    guest_start($title);
    echo '<p class="error-code">', $code, '</p>';
    echo '<h1>', e($title), '</h1>';
    echo '<p class="muted">', e($message), '</p>';
    echo '<a class="btn btn-primary btn-block" href="', e(url('index.php')), '">Back to ShieldLearn</a>';
    guest_end();
    exit;
}
