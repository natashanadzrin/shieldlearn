<?php
declare(strict_types=1);

const IDLE_TIMEOUT_SECONDS = 30 * 60;

function start_secure_session(): void
{
    // Own folder: other projects on the same XAMPP cannot mix with or expire our sessions.
    session_save_path(APP_ROOT . '/storage/sessions');
    session_name('SHIELDLEARN_SID');
    ini_set('session.use_strict_mode', '1');   // reject session ids that we did not create
    ini_set('session.use_only_cookies', '1');  // never accept a session id from the URL
    ini_set('session.gc_maxlifetime', '7200');

    session_set_cookie_params([
        'lifetime' => 0,                        // until the browser closes
        'path'     => url(),
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,                     // JavaScript cannot read the cookie
        'samesite' => 'Strict',                 // other websites cannot make the browser send it
    ]);
    session_start();
}

/** Remove the session data on the server and the cookie in the browser. */
function destroy_session(): void
{
    $_SESSION = [];
    $p = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires'  => time() - 3600,
        'path'     => $p['path'],
        'secure'   => $p['secure'],
        'httponly' => $p['httponly'],
        'samesite' => $p['samesite'],
    ]);
    session_destroy();
}
