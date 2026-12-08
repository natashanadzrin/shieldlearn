<?php
// Module 1, Tenant management: list SMEs, suspend and activate them.
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role([ROLE_PLATFORM_ADMIN]);

if (is_post()) {
    // A tenant id from the form is fine HERE only, because the Platform Administrator
    // manages every tenant. SME pages always use current_tenant_id().
    $tenantId = positive_int($_POST['tenant_id'] ?? null);
    $newStatus = match (post_string('action')) {
        'suspend'  => 'suspended',
        'activate' => 'active',
        default    => null,
    };
    $tenant = $tenantId ? query('SELECT tenant_id, name FROM tenant WHERE tenant_id = ?', [$tenantId])->fetch() : false;

    if (!$tenant || $newStatus === null) {
        flash('error', 'That change could not be made. Please try again.');
        redirect('platform/tenants.php');
    }

    $changed = query(
        'UPDATE tenant SET status = ? WHERE tenant_id = ? AND status <> ?',
        [$newStatus, $tenantId, $newStatus]
    )->rowCount();
    if ($changed) {
        $isSuspended = $newStatus === 'suspended';
        audit($isSuspended ? 'tenant_suspended' : 'tenant_activated', "SME: {$tenant['name']}");
        flash('success', $tenant['name'] . ($isSuspended ? ' is now suspended.' : ' is now active.'));
    }
    redirect('platform/tenants.php');
}

$tenants = query(
    "SELECT t.tenant_id, t.name, t.status, t.created_at,
            GROUP_CONCAT(IF(u.role = 'sme_admin', u.email, NULL) ORDER BY u.user_id SEPARATOR ', ') AS admin_emails,
            COUNT(IF(u.role = 'employee', 1, NULL)) AS employee_count
     FROM tenant t LEFT JOIN `user` u ON u.tenant_id = t.tenant_id
     GROUP BY t.tenant_id, t.name, t.status, t.created_at
     ORDER BY t.name"
)->fetchAll();

$count = count($tenants);
page_start('SMEs', 'tenants', $count === 1 ? '1 SME registered' : "$count SMEs registered");
?>
<section class="card">
    <div class="card-header">
        <h2>Registered SMEs</h2>
        <a class="btn btn-primary" href="<?= e(url('platform/tenant_create.php')) ?>"><?= icon('plus') ?>Register SME</a>
    </div>
    <?php if (!$tenants): ?>
        <div class="empty">
            <?= icon('building') ?>
            <h3>No SMEs yet</h3>
            <p>Register the first SME to give its team access to ShieldLearn.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">SME</th>
                        <th scope="col">SME Administrator</th>
                        <th scope="col" class="num">Employees</th>
                        <th scope="col">Registered</th>
                        <th scope="col">Status</th>
                        <th scope="col"><span class="visually-hidden">Action</span></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($tenants as $tenant): $isActive = $tenant['status'] === 'active'; ?>
                    <tr>
                        <td class="strong"><?= e($tenant['name']) ?></td>
                        <td data-label="SME Administrator"><?= e($tenant['admin_emails'] ?? 'None') ?></td>
                        <td class="num" data-label="Employees"><?= e($tenant['employee_count']) ?></td>
                        <td class="nowrap" data-label="Registered"><?= e(format_date($tenant['created_at'])) ?></td>
                        <td data-label="Status"><?= status_badge($tenant['status']) ?></td>
                        <td class="actions">
                            <form method="post"
                                data-confirm-title="<?= $isActive ? 'Suspend' : 'Activate' ?> <?= e($tenant['name']) ?>?"
                                data-confirm-text="<?= $isActive
                                    ? 'Everyone at this SME is logged out and cannot log in until you activate it again. No data is deleted.'
                                    : 'Everyone at this SME with an active account will be able to log in again.' ?>"
                                data-confirm-label="<?= $isActive ? 'Suspend SME' : 'Activate SME' ?>"
                                data-confirm-style="<?= $isActive ? 'btn-danger' : 'btn-primary' ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="tenant_id" value="<?= e($tenant['tenant_id']) ?>">
                                <input type="hidden" name="action" value="<?= $isActive ? 'suspend' : 'activate' ?>">
                                <button class="btn btn-small <?= $isActive ? 'btn-danger-outline' : 'btn-secondary' ?>" type="submit"
                                    aria-label="<?= $isActive ? 'Suspend' : 'Activate' ?> <?= e($tenant['name']) ?>"><?= $isActive ? 'Suspend' : 'Activate' ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php
page_end();
