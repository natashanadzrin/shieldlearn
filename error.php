<?php
// Friendly page for errors raised by Apache itself (see ErrorDocument in .htaccess).
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$code = (int) ($_SERVER['REDIRECT_STATUS'] ?? 404);
show_error_page(in_array($code, [403, 404], true) ? $code : 404);
