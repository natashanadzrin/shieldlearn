<?php
declare(strict_types=1);

/**
 * Write one line to the audit log: who, which tenant, what, from where, when.
 * User and tenant come from the session (the Platform Administrator has no tenant).
 * Pass them explicitly only when there is no session yet, e.g. a failed login.
 */
function audit(string $action, string $detail = '', ?int $userId = null, ?int $tenantId = null): void
{
    query(
        'INSERT INTO audit_log (tenant_id, user_id, action, detail, ip_address) VALUES (?, ?, ?, ?, ?)',
        [
            $tenantId ?? $_SESSION['tenant_id'] ?? null,
            $userId ?? $_SESSION['user_id'] ?? null,
            $action,
            mb_substr($detail, 0, 255),
            // REMOTE_ADDR only. X-Forwarded-For is sent by the client and can be faked.
            $_SERVER['REMOTE_ADDR'] ?? null,
        ]
    );
}

// ---- Reading the audit log (Module 8): admin/audit.php and platform/audit.php ----

/** Every action ShieldLearn records, with the name shown on the audit log page. */
const AUDIT_ACTIONS = [
    'login_success'          => 'Logged in',
    'login_failed'           => 'Login failed',
    'login_blocked'          => 'Login while locked',
    'login_refused'          => 'Login refused',
    'login_throttled'        => 'Too many failed logins',
    'account_locked'         => 'Account locked',
    'logout'                 => 'Logged out',
    'session_timeout'        => 'Session timed out',
    'password_changed'       => 'Changed own password',
    'password_change_failed' => 'Wrong current password',
    'access_denied'          => 'Access denied',
    'csrf_blocked'           => 'Form blocked (CSRF)',
    'user_created'           => 'Account created',
    'user_disabled'          => 'Account disabled',
    'user_enabled'           => 'Account enabled',
    'user_unlocked'          => 'Account unlocked',
    'password_reset'         => 'Password reset',
    'module_assigned'        => 'Module assigned',
    'tenant_created'         => 'SME registered',
    'tenant_suspended'       => 'SME suspended',
    'tenant_activated'       => 'SME activated',
    'module_uploaded'        => 'Module uploaded',
    'module_updated'         => 'Module updated',
    'question_added'         => 'Question added',
    'question_updated'       => 'Question updated',
    'question_deleted'       => 'Question deleted',
];

/** Security alerts: shown in red, and the "Security alerts only" filter. Keep in step with AUDIT_SQL. */
const AUDIT_ALERTS = [
    'login_failed', 'login_blocked', 'login_refused', 'login_throttled', 'account_locked',
    'password_change_failed', 'access_denied', 'csrf_blocked',
];

const AUDIT_PAGE_SIZE = 50;

/**
 * SECURITY (SQL injection): ONE fixed SQL text for every combination of filters. A filter
 * that is not used is sent as NULL and switches its own line off ("? IS NULL OR ...").
 * Nothing typed by the user is ever joined into the SQL; it only travels as a value.
 *
 * The first line limits the tenant. On the SME Administrator's page it is ALWAYS set to
 * the session's tenant, so other tenants' entries can never be selected.
 */
const AUDIT_SQL = "FROM audit_log l
     LEFT JOIN `user` u ON u.user_id = l.user_id
     LEFT JOIN tenant t ON t.tenant_id = l.tenant_id
     WHERE (? = 'all' OR (? = 'platform' AND l.tenant_id IS NULL) OR (? = 'one' AND l.tenant_id = ?))
       AND (? IS NULL OR l.action = ?
            OR (? = 'alerts' AND l.action IN ('login_failed', 'login_blocked', 'login_refused', 'login_throttled',
                                              'account_locked', 'password_change_failed', 'access_denied', 'csrf_blocked')))
       AND (? IS NULL OR l.created_at >= ?)
       AND (? IS NULL OR l.created_at < DATE_ADD(?, INTERVAL 1 DAY))
       AND (? IS NULL OR l.detail LIKE ? OR u.email LIKE ? OR u.full_name LIKE ? OR l.ip_address LIKE ?)";

function audit_label(string $action): string
{
    return AUDIT_ACTIONS[$action] ?? $action;
}

/**
 * The filters of an audit log page, read from the URL. Each value is checked against a
 * fixed list or format; anything else simply means "no filter".
 * $tenants (Platform Administrator only): [tenant_id => name] for the SME filter.
 */
function audit_filters(array $input, ?array $tenants = null): array
{
    $text = fn (string $key): string => is_string($input[$key] ?? null) ? trim($input[$key]) : '';

    $filters = ['q' => mb_substr($text('q'), 0, 100), 'action' => '', 'from' => '', 'to' => '', 'tenant' => ''];
    if ($text('action') === 'alerts' || isset(AUDIT_ACTIONS[$text('action')])) {
        $filters['action'] = $text('action');
    }
    foreach (['from', 'to'] as $key) {
        $date = DateTime::createFromFormat('!Y-m-d', $text($key));
        if ($date && $date->format('Y-m-d') === $text($key)) {
            $filters[$key] = $text($key);
        }
    }
    if ($tenants !== null && ($text('tenant') === 'platform' || isset($tenants[$text('tenant')]))) {
        $filters['tenant'] = $text('tenant');
    }
    $filters['page'] = min(positive_int($input['page'] ?? null) ?? 1, 100000);
    return $filters;
}

/**
 * One page of audit entries (newest first). Returns [rows, total, page, pages].
 * $scopeTenantId: the session's tenant for an SME Administrator; null for the Platform
 * Administrator, who may filter by SME instead.
 */
function audit_page(array $filters, ?int $scopeTenantId): array
{
    if ($scopeTenantId !== null) {
        $tenantMode = 'one';
        $tenantId = $scopeTenantId;
    } else {
        $tenantMode = match ($filters['tenant']) { '' => 'all', 'platform' => 'platform', default => 'one' };
        $tenantId = $tenantMode === 'one' ? (int) $filters['tenant'] : null;
    }
    $or = fn (string $value): ?string => $value === '' ? null : $value;
    // LIKE treats % and _ as wildcards, so a search for them is escaped to mean the character itself.
    $like = $filters['q'] === '' ? null : '%' . addcslashes($filters['q'], '%_\\') . '%';
    $params = [
        $tenantMode, $tenantMode, $tenantMode, $tenantId,
        $or($filters['action']), $filters['action'], $filters['action'],
        $or($filters['from']), $filters['from'] === '' ? null : $filters['from'] . ' 00:00:00',
        $or($filters['to']), $or($filters['to']),
        $like, $like, $like, $like, $like,
    ];

    $total = (int) query('SELECT COUNT(*) ' . AUDIT_SQL, $params)->fetchColumn();
    $pages = max(1, (int) ceil($total / AUDIT_PAGE_SIZE));
    $page  = min($filters['page'], $pages);
    $rows  = query(
        'SELECT l.log_id, l.created_at, l.action, l.detail, l.ip_address, t.name AS tenant_name,
                u.full_name, u.email, u.role ' . AUDIT_SQL . ' ORDER BY l.log_id DESC LIMIT ? OFFSET ?',
        [...$params, AUDIT_PAGE_SIZE, ($page - 1) * AUDIT_PAGE_SIZE]
    )->fetchAll();
    return [$rows, $total, $page, $pages];
}

/** The whole audit log page body: filters, table and paging. */
function audit_view(string $self, array $filters, array $result, ?array $tenants): void
{
    [$rows, $total, $page, $pages] = $result;
    $isFiltered = array_filter(array_diff_key($filters, ['page' => 1])) !== [];
    $link = fn (int $toPage): string => url($self . '?' . http_build_query(
        array_filter([...array_diff_key($filters, ['page' => 1]), 'page' => $toPage > 1 ? $toPage : null])
    ));
    ?>
    <form class="card filters" method="get" action="<?= e(url($self)) ?>" role="search" aria-label="Filter the audit log">
        <div class="field">
            <label for="q">Search</label>
            <input type="search" id="q" name="q" maxlength="100" value="<?= e($filters['q']) ?>" placeholder="Name, email or IP">
        </div>
        <div class="field">
            <label for="action">Action</label>
            <select id="action" name="action">
                <option value="">All actions</option>
                <option value="alerts"<?= $filters['action'] === 'alerts' ? ' selected' : '' ?>>Security alerts only</option>
                <?php foreach (AUDIT_ACTIONS as $action => $label): ?>
                    <option value="<?= e($action) ?>"<?= $filters['action'] === $action ? ' selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if ($tenants !== null): ?>
            <div class="field">
                <label for="tenant">SME</label>
                <select id="tenant" name="tenant">
                    <option value="">All</option>
                    <option value="platform"<?= $filters['tenant'] === 'platform' ? ' selected' : '' ?>>Platform (no SME)</option>
                    <?php foreach ($tenants as $id => $name): ?>
                        <option value="<?= e($id) ?>"<?= $filters['tenant'] === (string) $id ? ' selected' : '' ?>><?= e($name) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        <div class="field">
            <label for="from">From</label>
            <input type="date" id="from" name="from" value="<?= e($filters['from']) ?>">
        </div>
        <div class="field">
            <label for="to">To</label>
            <input type="date" id="to" name="to" value="<?= e($filters['to']) ?>">
        </div>
        <div class="filters-actions">
            <button class="btn btn-primary" type="submit"><?= icon('search') ?>Filter</button>
            <?php if ($isFiltered): ?><a class="btn btn-secondary" href="<?= e(url($self)) ?>">Clear</a><?php endif; ?>
        </div>
    </form>

    <section class="card">
        <div class="card-header">
            <h2><?= $isFiltered ? 'Matching entries' : 'All entries' ?></h2>
            <p class="muted"><?= $total === 0 ? 'None' : e(number_format(($page - 1) * AUDIT_PAGE_SIZE + 1) . '–' . number_format(min($page * AUDIT_PAGE_SIZE, $total)) . ' of ' . number_format($total)) ?></p>
        </div>
        <?php if (!$rows): ?>
            <div class="empty">
                <?= icon('list') ?>
                <h3><?= $isFiltered ? 'No entries match these filters' : 'No entries yet' ?></h3>
                <p><?= $isFiltered ? 'Try fewer filters or a wider date range.' : 'Logins and account changes will be recorded here.' ?></p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table table-audit">
                    <thead>
                        <tr>
                            <th scope="col">Time</th>
                            <th scope="col">Action</th>
                            <th scope="col">User</th>
                            <?php if ($tenants !== null): ?><th scope="col">SME</th><?php endif; ?>
                            <th scope="col">Detail</th>
                            <th scope="col">IP address</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $row): $alert = in_array($row['action'], AUDIT_ALERTS, true); ?>
                        <tr>
                            <td class="nowrap strong"><?= e(date('j M Y, g:i:s a', strtotime($row['created_at']))) ?></td>
                            <td data-label="Action"><span class="badge <?= $alert ? 'badge-danger' : 'badge-neutral' ?>"><?= e(audit_label($row['action'])) ?></span></td>
                            <td data-label="User"><?php if ($row['email'] !== null): ?>
                                <span><?= e($row['full_name']) ?><span class="cell-note"><?= e($row['email']) ?><?= $tenants !== null ? ' · ' . e(role_label($row['role'])) : '' ?></span></span>
                            <?php else: ?><span class="muted">Unknown</span><?php endif; ?></td>
                            <?php if ($tenants !== null): ?><td data-label="SME"><?= $row['tenant_name'] !== null ? e($row['tenant_name']) : '<span class="muted">Platform</span>' ?></td><?php endif; ?>
                            <td class="audit-detail" data-label="Detail"><?= e($row['detail']) ?></td>
                            <td class="nowrap" data-label="IP address"><?= e($row['ip_address']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($pages > 1): ?>
                <nav class="pager" aria-label="Audit log pages">
                    <?php if ($page > 1): ?><a class="btn btn-secondary btn-small" href="<?= e($link($page - 1)) ?>" rel="prev">Newer</a><?php endif; ?>
                    <span>Page <?= e($page) ?> of <?= e($pages) ?></span>
                    <?php if ($page < $pages): ?><a class="btn btn-secondary btn-small" href="<?= e($link($page + 1)) ?>" rel="next">Older</a><?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </section>
    <?php
}
