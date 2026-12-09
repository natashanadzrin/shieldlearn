<?php
declare(strict_types=1);

/** SECURITY: headers that tell the browser what this site allows. Sent with every PHP page. */
function send_security_headers(): void
{
    header_remove('X-Powered-By'); // do not advertise the PHP version

    // Only load scripts, styles, images, fonts and video from this site. Inline
    // <script> and onclick="" are blocked, so injected script would not run
    // even if one output somewhere was not escaped.
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; "
        . "img-src 'self'; font-src 'self'; media-src 'self'; connect-src 'self'; object-src 'none'; "
        . "base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
    header('X-Frame-Options: DENY');              // nobody can frame us (clickjacking)
    header('X-Content-Type-Options: nosniff');    // browser must not guess file types
    header('Referrer-Policy: strict-origin-when-cross-origin');

    // Pages show personal data (names, scores, audit entries). no-store keeps them out of
    // the browser cache, so after logout the Back button or the next person at a shared
    // computer cannot bring them back.
    header('Cache-Control: no-store, max-age=0');

    // Turn off browser features ShieldLearn never uses, so injected code could not use them either.
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=(), '
        . 'serial=(), bluetooth=(), display-capture=(), fullscreen=(self)');
    // Keep other websites' windows and pages from getting a handle on ours.
    header('Cross-Origin-Opener-Policy: same-origin');
    header('Cross-Origin-Resource-Policy: same-origin');
    header('X-Permitted-Cross-Domain-Policies: none');

    // Over HTTPS, tell the browser to use HTTPS only from now on (not sent on plain
    // http://localhost, where it would have no effect).
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        header('Strict-Transport-Security: max-age=31536000');
    }
}
