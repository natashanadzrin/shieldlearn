<?php
// Module 3, User management: the SME Administrator's employee list, with search and filter.
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role([ROLE_SME_ADMIN]);

const EMPLOYEE_STATUS_FILTERS = ['all' => 'All', 'active' => 'Active', 'disabled' => 'Disabled', 'locked' => 'Locked'];

// The filters come from the URL, so each is checked against a fixed list or length.
$search = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
$status = is_string($_GET['status'] ?? null) && isset(EMPLOYEE_STATUS_FILTERS[$_GET['status']]) ? $_GET['status'] : 'all';
$like   = $search === '' ? null : '%' . addcslashes($search, '%_\\') . '%';

// SECURITY (tenant separation): the tenant id comes from the session, so this page can
// only ever list the administrator's own employees. One fixed SQL text: a filter that is
// not used switches its own line off.
$employees = query(
    "SELECT u.user_id, u.full_name, u.email, u.status, u.created_at,
            (u.locked_until IS NOT NULL AND u.locked_until > NOW()) AS is_locked,
            (SELECT MAX(l.created_at) FROM audit_log l WHERE l.user_id = u.user_id AND l.action = 'login_success') AS last_login
     FROM `user` u
     WHERE u.tenant_id = ? AND u.role = 'employee'
       AND (? IS NULL OR u.full_name LIKE ? OR u.email LIKE ?)
       AND (? = 'all' OR (? = 'locked' AND u.locked_until > NOW()) OR u.status = ?)
     ORDER BY u.full_name",
    [current_tenant_id(), $like, $like, $like, $status, $status, $status]
)->fetchAll();

$counts = query(
    "SELECT COUNT(*) AS total, COUNT(IF(status = 'disabled', 1, NULL)) AS disabled
     FROM `user` WHERE tenant_id = ? AND role = 'employee'",
    [current_tenant_id()]
)->fetch();
$subtitle = ($counts['total'] === 1 ? '1 employee' : "{$counts['total']} employees")
    . ($counts['disabled'] ? ", {$counts['disabled']} disabled" : '');
$isFiltered = $search !== '' || $status !== 'all';

page_start('Employees', 'employees', $subtitle);
?>
<section class="card">
    <div class="card-header">
        <h2>Your team</h2>
        <a class="btn btn-primary" href="<?= e(url('admin/employee_create.php')) ?>"><?= icon('plus') ?>Add employee</a>
    </div>
    <?php if ($counts['total'] > 0): ?>
        <form class="filters filters-inline" method="get" action="<?= e(url('admin/employees.php')) ?>" role="search" aria-label="Find employees">
            <div class="field">
                <label for="q">Search</label>
                <input type="search" id="q" name="q" maxlength="100" value="<?= e($search) ?>" placeholder="Name or email">
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <?php foreach (EMPLOYEE_STATUS_FILTERS as $value => $label): ?>
                        <option value="<?= e($value) ?>"<?= $status === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filters-actions">
                <button class="btn btn-secondary" type="submit"><?= icon('search') ?>Find</button>
                <?php if ($isFiltered): ?><a class="btn btn-secondary" href="<?= e(url('admin/employees.php')) ?>">Clear</a><?php endif; ?>
            </div>
        </form>
    <?php endif; ?>
    <?php if (!$employees): ?>
        <div class="empty">
            <?= icon('users') ?>
            <?php if ($isFiltered): ?>
                <h3>No employees match</h3>
                <p>Try another name or status.</p>
            <?php else: ?>
                <h3>No employees yet</h3>
                <p>Add your first employee to start assigning training.</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Email</th>
                        <th scope="col">Last login</th>
                        <th scope="col">Added</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($employees as $employee): ?>
                    <tr>
                        <td class="strong"><a href="<?= e(url('admin/employee_view.php?id=' . $employee['user_id'])) ?>"><?= e($employee['full_name']) ?></a></td>
                        <td data-label="Email"><?= e($employee['email']) ?></td>
                        <td class="nowrap" data-label="Last login"><?= $employee['last_login'] ? e(format_date($employee['last_login'])) : '<span class="muted">Never</span>' ?></td>
                        <td class="nowrap" data-label="Added"><?= e(format_date($employee['created_at'])) ?></td>
                        <td class="nowrap" data-label="Status"><?= status_badge($employee['status']) ?><?= $employee['is_locked'] ? ' ' . status_badge('locked') : '' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php
page_end();
