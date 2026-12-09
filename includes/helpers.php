<?php
declare(strict_types=1);

/** Read a value from config.php, e.g. config('timezone'). */
function config(string $key): mixed
{
    static $config = null;
    $config ??= require APP_ROOT . '/config.php';
    return $config[$key];
}

/**
 * SECURITY (XSS): escape text before printing it in HTML. Characters such as
 * < > " ' become harmless entities, so injected <script> is shown as plain text.
 */
function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build a link inside the site: url('platform/tenants.php'). */
function url(string $path = ''): string
{
    return rtrim(config('base_path'), '/') . '/' . ltrim($path, '/');
}

/** Link to a file in assets/. The version number makes browsers load the newest copy. */
function asset(string $path): string
{
    return url('assets/' . $path) . '?v=' . filemtime(APP_ROOT . '/assets/' . $path);
}

/** $path always comes from our own code, never from user input (no open redirect). */
function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Read a POST field as clean text. Arrays and broken text encoding become ''. */
function post_string(string $key, bool $trim = true): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
        return '';
    }
    return $trim ? trim($value) : $value;
}

/** Turn an id from GET/POST into a positive whole number, or null if it is not one. */
function positive_int(mixed $value): ?int
{
    $int = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $int === false ? null : $int;
}

// ---- Validation: each function returns an error message, or null when valid ----

function validate_name(string $value, string $label, int $max): ?string
{
    $length = mb_strlen($value);
    if ($length < 2 || $length > $max) {
        return "$label must be between 2 and $max characters.";
    }
    if (preg_match('/[\x00-\x1F\x7F]/', $value)) {
        return "$label contains characters that are not allowed.";
    }
    return null;
}

function validate_email(string $value): ?string
{
    if (strlen($value) > 190 || filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
        return 'Enter a valid email address.';
    }
    return null;
}

/** Password policy: at least 8 characters, with letters and numbers. */
function validate_password(#[SensitiveParameter] string $value): ?string
{
    if (mb_strlen($value) < 8 || !preg_match('/\p{L}/u', $value) || !preg_match('/\d/', $value)) {
        return 'Use at least 8 characters, with letters and numbers.';
    }
    if (strlen($value) > 72 || str_contains($value, "\0")) { // bcrypt ignores anything after 72 bytes
        return 'Use 72 characters or fewer.';
    }
    if (in_array(mb_strtolower($value), COMMON_PASSWORDS, true)) {
        return 'This password is too common and easy to guess. Choose another.';
    }
    return null;
}

// SECURITY: passwords that meet the rules but are among the first an attacker tries.
const COMMON_PASSWORDS = [
    'password1', 'password12', 'password123', 'password1234', 'passw0rd', 'p@ssw0rd', 'p@ssword1',
    'password2024', 'password2025', 'password2026', 'qwerty123', 'qwerty1234', 'qwertyuiop1',
    'abc12345', 'abcd1234', 'a1b2c3d4', '1q2w3e4r', '1qaz2wsx', 'zaq12wsx', '12345678a',
    'abc123456', 'welcome1', 'welcome123', 'admin123', 'admin1234', 'administrator1', 'letmein1',
    'iloveyou1', 'sunshine1', 'football1', 'monkey123', 'dragon123', 'baseball1', 'superman1',
    'trustno1', 'changeme1', 'changeme123', 'default1', 'test1234', 'user1234', 'computer1',
    'malaysia1', 'malaysia123', 'shieldlearn1', 'shieldlearn123', 'company123', 'summer2026',
];

/** SECURITY: bcrypt is slow on purpose, so stolen hashes are very hard to crack. */
function hash_password(#[SensitiveParameter] string $value): string
{
    return password_hash($value, PASSWORD_BCRYPT, ['cost' => 12]);
}

// ---- Flash messages: shown once, on the next page ----

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function format_date(string $datetime): string
{
    return date('j M Y', strtotime($datetime));
}

function format_date_time(string $datetime): string
{
    return date('j M Y, g:i a', strtotime($datetime));
}
