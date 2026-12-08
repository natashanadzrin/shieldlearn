<?php
// Module 3, User management: the SME Administrator's employee list.
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role([ROLE_SME_ADMIN]);

// SECURITY (tenant separation): the tenant id comes from the session, so this page
// can only ever list the administrator's own employees.
$employees = query(
    "SELECT user_id, full_name, email, status, created_at
     FROM `user` WHERE tenant_id = ? AND role = 'employee' ORDER BY full_name",
    [current_tenant_id()]
)->fetchAll();

$count = count($employees);
page_start('Employees', 'employees', $count === 1 ? '1 employee' : "$count employees");
?>
<section class="card">
    <div class="card-header">
        <h2>Your team</h2>
        <a class="btn btn-primary" href="<?= e(url('admin/employee_create.php')) ?>"><?= icon('plus') ?>Add employee</a>
    </div>
    <?php if (!$employees): ?>
        <div class="empty">
            <?= icon('users') ?>
            <h3>No employees yet</h3>
            <p>Add your first employee to start assigning training.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Email</th>
                        <th scope="col">Added</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($employees as $employee): ?>
                    <tr>
                        <td class="strong"><a href="<?= e(url('admin/employee_view.php?id=' . $employee['user_id'])) ?>"><?= e($employee['full_name']) ?></a></td>
                        <td data-label="Email"><?= e($employee['email']) ?></td>
                        <td class="nowrap" data-label="Added"><?= e(format_date($employee['created_at'])) ?></td>
                        <td data-label="Status"><?= status_badge($employee['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php
page_end();
