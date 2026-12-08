<?php
declare(strict_types=1);

/** SECURITY: headers that tell the browser what this site allows. */
function send_security_headers(): void
{
    header_remove('X-Powered-By'); // do not advertise the PHP version

    // Only load scripts, styles, images, fonts and video from this site. Inline
    // <script> and onclick="" are blocked, so injected script would not run
    // even if one output somewhere was not escaped.
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; "
        . "img-src 'self'; font-src 'self'; media-src 'self'; object-src 'none'; "
        . "base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
    header('X-Frame-Options: DENY');              // nobody can frame us (clickjacking)
    header('X-Content-Type-Options: nosniff');    // browser must not guess file types
    header('Referrer-Policy: strict-origin-when-cross-origin');
}
