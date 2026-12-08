<?php
// SECURITY (CSRF): another website could make a logged-in user's browser send a form
// to us. Each of our forms carries a secret random token that only our pages know;
// a request without the right token is refused.
declare(strict_types=1);

function csrf_token(): string
{
    $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}

/** Put this inside every <form method="post">. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Called by bootstrap.php for every POST request. */
function csrf_verify(): void
{
    // PHP throws the whole form away (token included) when an upload is larger than
    // post_max_size, so explain that instead of blaming the token.
    if ($_POST === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > ini_parse_quantity(ini_get('post_max_size'))) {
        show_error_page(413, 'The file is too large', 'Please go back and choose a smaller file.');
    }
    $expected = $_SESSION['csrf_token'] ?? '';
    $sent = post_string('csrf_token');
    // hash_equals compares in constant time, so the token cannot be guessed by timing.
    if ($expected === '' || !hash_equals($expected, $sent)) {
        audit('csrf_blocked', 'Form without a valid token: ' . $_SERVER['SCRIPT_NAME']);
        show_error_page(403, 'This form has expired', 'For your security, please go back, reload the page and try again.');
    }
}
