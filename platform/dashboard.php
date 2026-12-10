<?php
// Module 7, Reports: the Platform Administrator's overview of usage across all SMEs.
//
// PRIVACY: this page shows totals per SME and per module only. Employee names and
// individual scores stay with each SME's own administrator.
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role([ROLE_PLATFORM_ADMIN]);

$summary = platform_summary();
$tenants = tenant_usage();
$modules = module_usage();

page_start('Dashboard', 'dashboard', 'Usage across ShieldLearn');
?>
<div class="stats">
    <?php
    $suspended = $summary['tenants'] - $summary['active_tenants'];
    stat_card('SMEs', (string) $summary['tenants'], $summary['active_tenants'] . ' active' . ($suspended ? ", $suspended suspended" : ''), '', 'building');
    stat_card(
        'Users',
        (string) ($summary['employees'] + $summary['sme_admins']),
        "{$summary['employees']} employees, {$summary['sme_admins']} SME admins",
        '',
        'users'
    );
    stat_card('Training modules', (string) $summary['modules'], $summary['ready_modules'] . ' ready to assign', '', 'book');
    stat_card(
        'Overall completion',
        $summary['completion'] === null ? '–' : $summary['completion'] . '%',
        $summary['assigned'] ? "{$summary['completed']} of {$summary['assigned']} assigned modules completed" : 'No training assigned yet',
        $summary['completion'] === null ? '' : ($summary['completion'] < 50 ? 'low' : ($summary['completion'] >= 80 ? 'good' : '')),
        'circle-check'
    );
    ?>
</div>

<div class="stack">
    <section class="card">
        <div class="card-header">
            <div>
                <h2>Usage by SME</h2>
                <p class="card-subtitle">Active employee accounts only.</p>
            </div>
            <a class="btn btn-secondary" href="<?= e(url('platform/tenants.php')) ?>">Manage SMEs</a>
        </div>
        <?php if (!$tenants): ?>
            <div class="empty">
                <?= icon('building') ?>
                <h3>No SMEs yet</h3>
                <p>Register the first SME to start tracking usage.</p>
                <a class="btn btn-primary" href="<?= e(url('platform/tenant_create.php')) ?>"><?= icon('plus') ?>Register SME</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">SME</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="num">Employees</th>
                            <th scope="col" class="num">Assigned</th>
                            <th scope="col">Completed</th>
                            <th scope="col" class="num">Quiz attempts</th>
                            <th scope="col" class="num">Average score</th>
                            <th scope="col">Last login</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($tenants as $row): ?>
                        <tr>
                            <td class="strong"><?= e($row['name']) ?></td>
                            <td data-label="Status"><?= status_badge($row['status']) ?></td>
                            <td class="num" data-label="Employees"><?= e($row['employees']) ?></td>
                            <td class="num" data-label="Assigned"><?= e($row['assigned']) ?></td>
                            <td data-label="Completed"><?= completion_bar($row['completion'], 'Training completed at ' . $row['name']) ?></td>
                            <td class="num" data-label="Quiz attempts"><?= e($row['attempts']) ?></td>
                            <td class="num" data-label="Average score"><?= percent_text($row['average_score'], 'No quizzes yet') ?></td>
                            <td class="nowrap" data-label="Last login"><?= $row['last_login'] ? e(format_date($row['last_login'])) : percent_text(null, 'Never') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="card-header">
            <h2>Usage by module</h2>
            <a class="btn btn-secondary" href="<?= e(url('platform/modules.php')) ?>">Manage modules</a>
        </div>
        <?php if (!$modules): ?>
            <div class="empty">
                <?= icon('play') ?>
                <h3>No training modules yet</h3>
                <p>Upload the first module so SMEs can assign it.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Module</th>
                            <th scope="col" class="num">SMEs using it</th>
                            <th scope="col" class="num">Assigned</th>
                            <th scope="col">Completed</th>
                            <th scope="col" class="num">Quiz attempts</th>
                            <th scope="col" class="num">Average score</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($modules as $row): ?>
                        <tr>
                            <td class="strong"><a href="<?= e(url('platform/module_view.php?id=' . $row['module_id'])) ?>"><?= e($row['title']) ?></a><span class="cell-note"><?= e(topic_label($row['topic'])) ?></span></td>
                            <td class="num" data-label="SMEs using it"><?= e($row['tenants']) ?></td>
                            <td class="num" data-label="Assigned"><?= e($row['assigned']) ?></td>
                            <td data-label="Completed"><?= completion_bar($row['completion'], 'Completed: ' . $row['title']) ?></td>
                            <td class="num" data-label="Quiz attempts"><?= e($row['attempts']) ?></td>
                            <td class="num" data-label="Average score"><?= percent_text($row['average_score'], 'No quizzes yet') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php
page_end();
