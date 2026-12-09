<?php
// Authentication (who are you?) and authorization (what may you do?).
declare(strict_types=1);

const ROLE_PLATFORM_ADMIN = 'platform_admin';
const ROLE_SME_ADMIN      = 'sme_admin';
const ROLE_EMPLOYEE       = 'employee';

const MAX_FAILED_ATTEMPTS = 5;
const LOCKOUT_MINUTES     = 15;
// Failed logins allowed from one IP address within LOCKOUT_MINUTES, across ALL accounts.
// Stops someone trying one common password against many emails (password spraying),
// which the per-account lockout alone would not catch.
const MAX_FAILED_PER_IP   = 30;

// A valid bcrypt hash of a random password nobody knows. See attempt_login().
const DUMMY_HASH = '$2y$12$wWJLu6YQ3teTfqlBinRzP.cphtvroTcqh0iX.U8RLvKMTtLIyMlJa';

/**
 * Try to log in. Returns 'ok', 'invalid', 'disabled', 'suspended' or 'throttled'.
 *
 * SECURITY: an unknown email, a wrong password and a locked account all return
 * 'invalid', so the login page never reveals whether an email is registered.
 * 'disabled' and 'suspended' are only returned after the correct password.
 */
function attempt_login(string $email, #[SensitiveParameter] string $password): string
{
    // SECURITY (password spraying): too many failures from this IP address recently, so
    // every login from it is refused for a while, even with a correct password. The count
    // comes from the audit log, so no extra table is needed.
    $recentFailures = query(
        "SELECT COUNT(*) FROM audit_log
         WHERE ip_address = ? AND action IN ('login_failed', 'login_blocked', 'login_throttled')
           AND created_at > NOW() - INTERVAL ? MINUTE",
        [$_SERVER['REMOTE_ADDR'] ?? '', LOCKOUT_MINUTES]
    )->fetchColumn();
    if ($recentFailures >= MAX_FAILED_PER_IP) {
        password_verify($password, DUMMY_HASH); // same timing as a real check
        audit('login_throttled', "Too many failed logins from this address: $email", null, null);
        return 'throttled';
    }

    $pdo = db();

    // FOR UPDATE locks this user's row until commit. Without it, an attacker could send
    // many guesses at the same moment and all would be checked before the counter rises.
    $pdo->beginTransaction();
    try {
        $user = query(
            'SELECT user_id, tenant_id, password_hash, role, status, failed_attempts,
                    (locked_until IS NOT NULL AND locked_until > NOW())  AS is_locked,
                    (locked_until IS NOT NULL AND locked_until <= NOW()) AS lock_expired
             FROM `user` WHERE email = ? FOR UPDATE',
            [$email]
        )->fetch();

        if (!$user || $user['is_locked']) {
            $pdo->commit();
            // Do the same slow bcrypt work as a real check. Otherwise the faster reply
            // would tell an attacker that the email does not exist.
            password_verify($password, DUMMY_HASH);
            if ($user) {
                audit('login_blocked', "Login attempt while account is locked: $email", $user['user_id'], $user['tenant_id']);
            } else {
                audit('login_failed', "Unknown email: $email");
            }
            return 'invalid';
        }

        if (!password_verify($password, $user['password_hash'])) {
            $failed = ($user['lock_expired'] ? 0 : $user['failed_attempts']) + 1;
            $lockNow = $failed >= MAX_FAILED_ATTEMPTS;
            query(
                'UPDATE `user` SET failed_attempts = ?,
                        locked_until = IF(?, DATE_ADD(NOW(), INTERVAL ? MINUTE), NULL)
                 WHERE user_id = ?',
                [$failed, (int) $lockNow, LOCKOUT_MINUTES, $user['user_id']]
            );
            $pdo->commit();
            audit('login_failed', "Wrong password for $email (attempt $failed of " . MAX_FAILED_ATTEMPTS . ')', $user['user_id'], $user['tenant_id']);
            if ($lockNow) {
                audit('account_locked', "$email locked for " . LOCKOUT_MINUTES . ' minutes', $user['user_id'], $user['tenant_id']);
            }
            return 'invalid';
        }

        query('UPDATE `user` SET failed_attempts = 0, locked_until = NULL WHERE user_id = ?', [$user['user_id']]);
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $ex;
    }

    if ($user['status'] !== 'active') {
        audit('login_refused', "Account is disabled: $email", $user['user_id'], $user['tenant_id']);
        return 'disabled';
    }
    if ($user['tenant_id'] !== null) {
        $tenantStatus = query('SELECT status FROM tenant WHERE tenant_id = ?', [$user['tenant_id']])->fetchColumn();
        if ($tenantStatus !== 'active') {
            audit('login_refused', "Organisation is suspended: $email", $user['user_id'], $user['tenant_id']);
            return 'suspended';
        }
    }

    // SECURITY (session fixation): a session id planted before login becomes useless,
    // because a new id is issued and the old one deleted.
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['user_id']       = $user['user_id'];
    $_SESSION['tenant_id']     = $user['tenant_id'];
    $_SESSION['role']          = $user['role'];
    $_SESSION['last_activity'] = time();
    $_SESSION['password_mark'] = password_mark($user['password_hash']);
    audit('login_success', "$email logged in");
    return 'ok';
}

/**
 * A fingerprint of the stored password hash, kept in the session. When the password is
 * reset the fingerprint no longer matches, so sessions opened with the old password end.
 */
function password_mark(string $passwordHash): string
{
    return hash('sha256', $passwordHash);
}

/** The logged-in user's details. Only valid after require_login() or require_role(). */
function current_user(): array
{
    global $currentUser;
    if (!isset($currentUser)) {
        throw new LogicException('current_user() called before require_login()');
    }
    return $currentUser;
}

/**
 * SECURITY (tenant separation): the ONLY place SME pages may get the tenant id from.
 * It comes from the session, which is stored on the server where the user cannot edit
 * it. It is never read from the URL or a form.
 */
function current_tenant_id(): int
{
    current_user(); // makes sure the login check has run
    if ($_SESSION['tenant_id'] === null) {
        throw new LogicException('The Platform Administrator has no tenant');
    }
    return $_SESSION['tenant_id'];
}

function require_login(): array
{
    global $currentUser;
    if (isset($currentUser)) {
        return $currentUser;
    }
    if (!isset($_SESSION['user_id'])) {
        redirect('login.php');
    }
    if (time() - $_SESSION['last_activity'] > IDLE_TIMEOUT_SECONDS) {
        audit('session_timeout', 'Logged out after 30 minutes without activity');
        destroy_session();
        redirect('login.php?m=timeout');
    }

    // Re-check the account on EVERY request. Disabling a user or suspending an SME
    // therefore takes effect immediately, not only at the next login.
    $user = query(
        'SELECT u.user_id, u.tenant_id, u.full_name, u.email, u.role, u.status, u.password_hash,
                t.name AS tenant_name, t.status AS tenant_status
         FROM `user` u LEFT JOIN tenant t ON t.tenant_id = u.tenant_id
         WHERE u.user_id = ?',
        [$_SESSION['user_id']]
    )->fetch();

    $stillAllowed = $user
        && $user['status'] === 'active'
        && $user['role'] === $_SESSION['role']
        && hash_equals(password_mark($user['password_hash']), $_SESSION['password_mark'] ?? '')
        && $user['tenant_id'] === $_SESSION['tenant_id']
        && ($user['tenant_id'] === null || $user['tenant_status'] === 'active');
    if (!$stillAllowed) {
        destroy_session();
        redirect('login.php?m=ended');
    }

    unset($user['password_hash']); // pages never need it
    $_SESSION['last_activity'] = time();
    return $currentUser = $user;
}

/**
 * Check the logged-in user's current password before they may change it.
 *
 * SECURITY: a wrong password counts towards the same lockout as the login page, so
 * someone at an unattended, logged-in computer cannot use this form to guess the
 * password. At the 5th wrong try the account is locked and the session ends.
 */
function check_current_password(#[SensitiveParameter] string $password): bool
{
    $user = current_user();
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $row = query(
            'SELECT password_hash, failed_attempts,
                    (locked_until IS NOT NULL AND locked_until <= NOW()) AS lock_expired
             FROM `user` WHERE user_id = ? FOR UPDATE',
            [$user['user_id']]
        )->fetch();
        if (password_verify($password, $row['password_hash'])) {
            $pdo->commit();
            return true;
        }
        $failed = ($row['lock_expired'] ? 0 : $row['failed_attempts']) + 1;
        $lockNow = $failed >= MAX_FAILED_ATTEMPTS;
        query(
            'UPDATE `user` SET failed_attempts = ?,
                    locked_until = IF(?, DATE_ADD(NOW(), INTERVAL ? MINUTE), locked_until)
             WHERE user_id = ?',
            [$failed, (int) $lockNow, LOCKOUT_MINUTES, $user['user_id']]
        );
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $ex;
    }

    audit('password_change_failed', "Wrong current password (attempt $failed of " . MAX_FAILED_ATTEMPTS . ')');
    if ($lockNow) {
        audit('account_locked', "{$user['email']} locked for " . LOCKOUT_MINUTES . ' minutes');
        destroy_session();
        redirect('login.php?m=locked');
    }
    return false;
}

/** Put this at the top of every protected page: require_role([ROLE_SME_ADMIN]); */
function require_role(array $roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        deny_access("Role {$user['role']} tried to open " . $_SERVER['SCRIPT_NAME']);
    }
    return $user;
}

/** Refuse the request: 403 page plus a line in the audit log. */
function deny_access(string $detail): never
{
    audit('access_denied', $detail);
    show_error_page(403);
}

/**
 * SECURITY (IDOR): the employee id comes from the URL, so the user can change it to any
 * number. The query therefore also requires the session's tenant. Another tenant's
 * employee gives no row and is refused. A number that does not exist gets the same 403,
 * so nobody can find out which ids are in use.
 */
function require_own_employee(mixed $id): array
{
    $employeeId = positive_int($id);
    $employee = $employeeId ? query(
        "SELECT user_id, full_name, email, status, created_at,
                IF(locked_until > NOW(), locked_until, NULL) AS locked_until
         FROM `user` WHERE user_id = ? AND tenant_id = ? AND role = 'employee'",
        [$employeeId, current_tenant_id()]
    )->fetch() : false;

    if (!$employee) {
        deny_access('Tried to open employee id ' . ($employeeId ?? 'invalid') . ', which is not in their tenant');
    }
    return $employee;
}

/** The first page each role sees after login. */
function home_page(string $role): string
{
    return match ($role) {
        ROLE_PLATFORM_ADMIN => 'platform/dashboard.php',
        ROLE_SME_ADMIN      => 'admin/dashboard.php',
        ROLE_EMPLOYEE       => 'employee/dashboard.php',
    };
}

function role_label(string $role): string
{
    return match ($role) {
        ROLE_PLATFORM_ADMIN => 'Platform Administrator',
        ROLE_SME_ADMIN      => 'SME Administrator',
        ROLE_EMPLOYEE       => 'SME Employee',
    };
}
