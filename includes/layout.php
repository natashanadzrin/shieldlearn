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
        'print'    => '<path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8" rx="1"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" '
        . 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[$name] . '</svg>';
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
<body class="app">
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
        <button class="menu-button" type="button" aria-controls="sidebar" aria-expanded="false" aria-label="Menu" data-menu-toggle><?= icon('menu') ?></button>
        <div class="topbar-title">
            <h1><?= e($title) ?></h1>
            <?php if ($subtitle !== ''): ?><p><?= e($subtitle) ?></p><?php endif; ?>
        </div>
        <?php if ($user['tenant_name'] !== null): ?>
            <span class="topbar-tenant"><?= icon('building') ?><?= e($user['tenant_name']) ?></span>
        <?php endif; ?>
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

/** Pages without the sidebar: login and error pages. */
function guest_start(string $title): void
{
    html_head($title);
    ?>
<body class="guest">
<main class="guest-card">
    <div class="guest-brand"><?= brand() ?></div>
    <?php
}

function guest_end(): void
{
    echo "</main>\n</body>\n</html>\n";
}

function flash_messages(): void
{
    echo '<div class="toasts" role="status">';
    foreach (take_flashes() as $flash) {
        echo '<div class="toast toast-', e($flash['type']), '" data-toast>',
            '<p>', e($flash['message']), '</p>',
            '<button type="button" aria-label="Dismiss message" data-toast-close>', icon('close'), '</button></div>';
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
