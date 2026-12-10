<?php
// The shared look of every page: sidebar, top bar, icons, badges and form fields.
declare(strict_types=1);

/** Inline SVG icon. Decorative, so hidden from screen readers. */
function icon(string $name): string
{
    $paths = [
        'shield'   => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m8.5 12 2.5 2.5 4.5-5"/>',
        'building' => '<rect x="5" y="2" width="14" height="20" rx="2"/><path d="M9 7h1M14 7h1M9 11h1M14 11h1M9 15h1M14 15h1M10 22v-3h4v3"/>',
        'users'    => '<circle cx="9" cy="8" r="4"/><path d="M2 21v-1a6 6 0 0 1 6-6h2a6 6 0 0 1 6 6v1M16 4.2a4 4 0 0 1 0 7.6M19 14.6a6 6 0 0 1 3 5.4v1"/>',
        'book'     => '<path d="M12 6.5C10 5 7 4.5 3 4.5v14c4 0 7 .5 9 2 2-1.5 5-2 9-2v-14c-4 0-7 .5-9 2zM12 6.5v14"/>',
        'logout'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'menu'     => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'close'    => '<path d="M6 6l12 12M18 6 6 18"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'play'     => '<circle cx="12" cy="12" r="10"/><path d="m10 8 6 4-6 4z"/>',
        'check'    => '<path d="m5 12.5 4.5 4.5L19 7"/>',
        'lock'     => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M3 10h18M8 2v4M16 2v4"/>',
        'back'     => '<path d="M19 12H5M12 19l-7-7 7-7"/>',
        'home'     => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'chart'    => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'alert'    => '<path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0zM12 9v4M12 17h.01"/>',
        'key'      => '<circle cx="7.5" cy="15.5" r="4.5"/><path d="m10.7 12.3 9.8-9.8M17 6l3 3M14.5 8.5l2.5 2.5"/>',
        'list'     => '<path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01"/>',
        'search'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'sun'      => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
        'moon'     => '<path d="M20.5 14.5A8.5 8.5 0 0 1 9.5 3.5a8.5 8.5 0 1 0 11 11z"/>',
        'mail'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 6.5 8.5 6.5 8.5-6.5"/>',
        'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'award'    => '<circle cx="12" cy="9" r="6"/><path d="m8.5 14 -1.5 8 5-3 5 3-1.5-8"/>',
        'circle-check' => '<circle cx="12" cy="12" r="9"/><path d="m8 12.5 2.8 2.8L16.5 9.5"/>',
        'mask'     => '<path d="M3 6c3-1.5 6-1.5 9 0 3-1.5 6-1.5 9 0v4c0 5-4 8-9 8s-9-3-9-8z"/><path d="M7.5 10.5h2.5M14 10.5h2.5"/>',
        'print'    => '<path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8" rx="1"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" '
        . 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[$name] . '</svg>';
}

/** The icon shown on a module's thumbnail, by topic. */
function topic_icon(string $topic): string
{
    return icon(match ($topic) {
        'phishing'           => 'mail',
        'ransomware'         => 'lock',
        'password_security'  => 'key',
        'social_engineering' => 'mask',
        'email_security'     => 'shield',
        default              => 'book',
    });
}

/** Decorative thumbnail for a module card: topic colour, topic icon and a play overlay on hover. */
function module_thumb(string $topic, string $extraClass = ''): string
{
    return '<div class="module-thumb thumb-' . e($topic) . ($extraClass !== '' ? ' ' . e($extraClass) : '') . '" aria-hidden="true">'
        . topic_icon($topic) . '<span class="thumb-play">' . icon('play') . '</span></div>';
}

/** Light/dark switch. Hidden until app.js runs, because it needs JavaScript to work. */
function theme_toggle(string $extraClass = ''): string
{
    return '<button class="icon-button theme-toggle' . ($extraClass !== '' ? ' ' . e($extraClass) : '') . '" type="button" '
        . 'aria-label="Dark mode" aria-pressed="false" data-tooltip="Dark mode" data-theme-toggle hidden>'
        . '<span class="icon-moon">' . icon('moon') . '</span><span class="icon-sun">' . icon('sun') . '</span></button>';
}

function brand(): string
{
    return '<span class="brand"><span class="brand-mark">' . icon('shield') . '</span>ShieldLearn</span>';
}

function menu_items(string $role): array
{
    return match ($role) {
        ROLE_PLATFORM_ADMIN => [
            ['dashboard', 'Dashboard', 'home', 'platform/dashboard.php'],
            ['tenants', 'SMEs', 'building', 'platform/tenants.php'],
            ['modules', 'Training modules', 'play', 'platform/modules.php'],
            ['audit', 'Audit log', 'list', 'platform/audit.php'],
        ],
        ROLE_SME_ADMIN      => [
            ['dashboard', 'Dashboard', 'home', 'admin/dashboard.php'],
            ['employees', 'Employees', 'users', 'admin/employees.php'],
            ['training', 'Assign training', 'play', 'admin/training.php'],
            ['reports', 'Reports', 'chart', 'admin/reports.php'],
            ['audit', 'Audit log', 'list', 'admin/audit.php'],
        ],
        ROLE_EMPLOYEE       => [
            ['learning', 'My learning', 'book', 'employee/dashboard.php'],
            ['progress', 'My progress', 'chart', 'employee/progress.php'],
        ],
    };
}

function html_head(string $title, array $scripts = []): void
{
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · ShieldLearn</title>
    <link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
    <script src="<?= e(asset('js/theme.js')) ?>"></script>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <?php foreach (['js/app.js', ...$scripts] as $script): ?>
    <script src="<?= e(asset($script)) ?>" defer></script>
    <?php endforeach; ?>
</head>
    <?php
}

/** Pages for logged-in users. $active is the menu key to highlight, $scripts are extra JS files. */
function page_start(string $title, string $active, string $subtitle = '', array $scripts = []): void
{
    $user = current_user();
    html_head($title, $scripts);
    ?>
<body class="app<?= in_array($active, ['dashboard', 'learning', 'progress'], true) ? ' has-hero' : '' ?>">
<a class="skip-link" href="#main">Skip to content</a>
<aside class="sidebar" id="sidebar">
    <a class="sidebar-brand" href="<?= e(url(home_page($user['role']))) ?>"><?= brand() ?></a>
    <nav class="sidebar-nav" aria-label="Main menu">
        <?php foreach (menu_items($user['role']) as [$key, $label, $iconName, $path]): ?>
            <a class="nav-link<?= $key === $active ? ' is-active' : '' ?>" href="<?= e(url($path)) ?>"<?= $key === $active ? ' aria-current="page"' : '' ?>>
                <?= icon($iconName) ?><?= e($label) ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-user">
        <p class="user-name"><?= e($user['full_name']) ?></p>
        <p class="user-role"><?= e(role_label($user['role'])) ?></p>
        <a class="nav-link<?= $active === 'password' ? ' is-active' : '' ?>" href="<?= e(url('password.php')) ?>"<?= $active === 'password' ? ' aria-current="page"' : '' ?>><?= icon('key') ?>Change password</a>
        <form method="post" action="<?= e(url('logout.php')) ?>">
            <?= csrf_field() ?>
            <button class="nav-link" type="submit"><?= icon('logout') ?>Log out</button>
        </form>
    </div>
</aside>
<div class="sidebar-overlay" data-menu-close></div>
<div class="content">
    <header class="topbar">
        <button class="menu-button" type="button" aria-controls="sidebar" aria-expanded="false" aria-label="Menu" data-tooltip="Menu" data-menu-toggle><?= icon('menu') ?></button>
        <div class="topbar-title">
            <h1><?= e($title) ?></h1>
            <?php if ($subtitle !== ''): ?><p><?= e($subtitle) ?></p><?php endif; ?>
        </div>
        <?php if ($user['tenant_name'] !== null): ?>
            <span class="topbar-tenant"><?= icon('building') ?><?= e($user['tenant_name']) ?></span>
        <?php endif; ?>
        <?= theme_toggle() ?>
    </header>
    <main class="main" id="main">
    <?php
}

function page_end(): void
{
    ?>
    </main>
</div>
<?php flash_messages(); ?>
<dialog class="modal" id="confirm-dialog" aria-labelledby="confirm-title" aria-describedby="confirm-text">
    <h2 id="confirm-title"></h2>
    <p id="confirm-text"></p>
    <div class="modal-actions">
        <button class="btn btn-secondary" type="button" data-confirm-cancel>Cancel</button>
        <button class="btn" type="button" data-confirm-ok></button>
    </div>
</dialog>
</body>
</html>
    <?php
}

/**
 * Pages without the sidebar: login and error pages. $split adds the branded panel
 * beside the card (used by the login page).
 */
function guest_start(string $title, bool $split = false): void
{
    html_head($title);
    if (!$split): ?>
<body class="guest">
<?= theme_toggle('guest-theme') ?>
<main class="guest-card">
    <div class="guest-brand"><?= brand() ?></div>
    <?php else: ?>
<body class="guest guest-split">
<?= theme_toggle('guest-theme') ?>
<main class="auth">
    <section class="auth-brand" aria-label="About ShieldLearn">
        <?= brand() ?>
        <?= shield_art() ?>
        <div class="auth-tagline">
            <h2>Cybersecurity awareness, one short lesson at a time.</h2>
            <p>Help your team spot phishing, ransomware and scams before they cause harm.</p>
            <ul class="auth-points">
                <li><?= icon('check') ?>Short videos on real threats</li>
                <li><?= icon('check') ?>Quick quizzes, marked instantly</li>
                <li><?= icon('check') ?>Progress your managers can see</li>
            </ul>
        </div>
    </section>
    <div class="auth-main">
        <div class="guest-card">
            <div class="guest-brand"><?= brand() ?></div>
    <?php endif;
}

function guest_end(bool $split = false): void
{
    echo $split ? "        </div>\n    </div>\n" : '', "</main>\n</body>\n</html>\n";
}

/** Decorative shield drawing for the login panel. Colours are fixed: it always sits on the indigo panel. */
function shield_art(): string
{
    return <<<'SVG'
<svg class="auth-art" viewBox="0 0 320 280" fill="none" aria-hidden="true" focusable="false">
  <defs>
    <linearGradient id="shield-fill" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0" stop-color="#ffffff"/>
      <stop offset="1" stop-color="#d9d6ff"/>
    </linearGradient>
  </defs>
  <circle cx="160" cy="140" r="118" fill="#ffffff" fill-opacity="0.07"/>
  <circle cx="160" cy="140" r="86" fill="#ffffff" fill-opacity="0.07"/>
  <path d="M160 46 236 74v62c0 56-34 94-76 114-42-20-76-58-76-114V74z" fill="url(#shield-fill)"/>
  <path d="M160 46 236 74v62c0 56-34 94-76 114" stroke="#ffffff" stroke-opacity="0.5" stroke-width="2"/>
  <path d="m126 146 24 24 46-50" stroke="#3a31b8" stroke-width="14" stroke-linecap="round" stroke-linejoin="round"/>
  <g transform="translate(58 92)"><g class="float">
    <circle r="26" fill="#ffffff"/>
    <rect x="-12" y="-8" width="24" height="17" rx="3" stroke="#3a31b8" stroke-width="2.5"/>
    <path d="m-11-6 11 8 11-8" stroke="#3a31b8" stroke-width="2.5" stroke-linecap="round"/>
  </g></g>
  <g transform="translate(266 116)"><g class="float float-2">
    <circle r="22" fill="#ffffff"/>
    <rect x="-9" y="-2" width="18" height="13" rx="2.5" stroke="#3a31b8" stroke-width="2.5"/>
    <path d="M-5-2v-4a5 5 0 0 1 10 0v4" stroke="#3a31b8" stroke-width="2.5"/>
  </g></g>
  <g transform="translate(246 226)"><g class="float float-3">
    <circle r="18" fill="#b9f3d3"/>
    <path d="m-7 0 5 5 9-10" stroke="#146c43" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
  </g></g>
  <circle cx="84" cy="214" r="6" fill="#ffffff" fill-opacity="0.5"/>
  <circle cx="226" cy="44" r="4" fill="#ffffff" fill-opacity="0.6"/>
  <circle cx="40" cy="170" r="3" fill="#ffffff" fill-opacity="0.5"/>
</svg>
SVG;
}

function flash_messages(): void
{
    echo '<div class="toasts" role="status">';
    foreach (take_flashes() as $flash) {
        echo '<div class="toast toast-', e($flash['type']), '" data-toast>',
            '<p>', e($flash['message']), '</p>',
            '<button type="button" aria-label="Dismiss message" data-tooltip="Dismiss" data-toast-close>', icon('close'), '</button></div>';
    }
    echo '</div>';
}

function status_badge(string $status): string
{
    $class = match ($status) {
        'active', 'passed', 'completed', 'ready',
        'on track'                               => 'badge-success',
        'suspended', 'failed', 'overdue',
        'locked'                                 => 'badge-danger',
        'in progress', 'needs questions',
        'needs training'                         => 'badge-warning',
        default                                  => 'badge-neutral',
    };
    return '<span class="badge ' . $class . '">' . e(ucfirst($status)) . '</span>';
}

/**
 * A labelled form field with an optional hint and inline error message.
 * Types: any <input> type, 'textarea', or 'select' (with 'choices' => [value => label]).
 */
function form_field(string $name, string $label, array $options = []): void
{
    $type     = $options['type'] ?? 'text';
    $value    = $options['value'] ?? '';
    $required = $options['required'] ?? true;
    $error    = $options['error'] ?? null;
    $hint     = $error ? null : ($options['hint'] ?? null); // the error replaces the hint

    $attributes = ['id' => $name, 'name' => $name];
    foreach (['min', 'max', 'accept', 'data-max-bytes'] as $key) {
        if (isset($options[$key])) {
            $attributes[$key] = $options[$key];
        }
    }
    if (in_array($type, ['text', 'email', 'password', 'textarea'], true)) {
        $attributes['maxlength'] = $options['maxlength'] ?? 190;
    }
    if (!in_array($type, ['textarea', 'select', 'file'], true)) {
        $attributes['autocomplete'] = $options['autocomplete'] ?? 'off';
        $attributes['value'] = $type === 'password' ? '' : $value; // never send a password back
    }
    if ($error || $hint) {
        $attributes['aria-describedby'] = $error ? "$name-error" : "$name-hint";
    }
    if ($error) {
        $attributes['aria-invalid'] = 'true';
    }
    $html = '';
    foreach ($attributes as $key => $attributeValue) {
        $html .= ' ' . $key . '="' . e($attributeValue) . '"';
    }
    $html .= ($required ? ' required' : '') . (!empty($options['autofocus']) ? ' autofocus' : '');
    ?>
    <div class="field<?= $error ? ' has-error' : '' ?>">
        <label for="<?= e($name) ?>"><?= e($label) ?><?php if (!$required): ?> <span class="muted">(optional)</span><?php endif; ?></label>
        <?php if ($type === 'textarea'): ?>
            <textarea rows="<?= e($options['rows'] ?? 4) ?>"<?= $html ?>><?= e($value) ?></textarea>
        <?php elseif ($type === 'select'): ?>
            <select<?= $html ?>>
                <option value="">Choose</option>
                <?php foreach ($options['choices'] as $choice => $choiceLabel): ?>
                    <option value="<?= e($choice) ?>"<?= (string) $choice === (string) $value ? ' selected' : '' ?>><?= e($choiceLabel) ?></option>
                <?php endforeach; ?>
            </select>
        <?php else: ?>
            <input type="<?= e($type) ?>"<?= $html ?>>
        <?php endif; ?>
        <?php if ($hint): ?><p class="field-hint" id="<?= e($name) ?>-hint"><?= e($hint) ?></p><?php endif; ?>
        <?php if ($error): ?><p class="field-error" id="<?= e($name) ?>-error"><?= e($error) ?></p><?php endif; ?>
    </div>
    <?php
}
