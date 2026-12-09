<?php
// The employee's start page: their assigned modules.
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
$user = require_role([ROLE_EMPLOYEE]);

// SECURITY: only rows that belong to the logged-in employee.
$modules = query(
    'SELECT m.module_id, m.title, m.topic, m.duration, a.due_date,
            p.progress_id IS NOT NULL AS started, COALESCE(p.video_watched, 0) AS video_watched,
            COALESCE(p.quiz_passed, 0) AS quiz_passed, p.completed_date
     FROM assignment a
     JOIN module m ON m.module_id = a.module_id
     LEFT JOIN progress p ON p.user_id = a.user_id AND p.module_id = a.module_id
     WHERE a.user_id = ? AND a.tenant_id = ?
     ORDER BY a.due_date IS NULL, a.due_date, m.title',
    [$user['user_id'], current_tenant_id()]
)->fetchAll();

$sections = [
    'Continue learning' => array_filter($modules, fn (array $module): bool => !$module['quiz_passed']),
    'Completed'         => array_filter($modules, fn (array $module): bool => (bool) $module['quiz_passed']),
];

page_start('My learning', 'learning', 'Welcome, ' . $user['full_name']);

if (!$modules): ?>
<section class="card">
    <div class="empty">
        <?= icon('book') ?>
        <h2>No modules assigned yet</h2>
        <p>When your administrator assigns you a training module, it will appear here.</p>
    </div>
</section>
<?php endif;

foreach ($sections as $heading => $list):
    if (!$list) {
        continue;
    } ?>
<section class="module-section">
    <h2><?= e($heading) ?></h2>
    <div class="module-grid">
        <?php foreach ($list as $module): [$status, $percent] = learning_status($module); ?>
            <article class="card module-card">
                <div class="module-top">
                    <p class="module-topic"><?= e(topic_label($module['topic'])) ?></p>
                    <?= status_badge($status) ?>
                </div>
                <h3><?= e($module['title']) ?></h3>
                <p class="module-meta">
                    <?php if ($module['duration'] !== null): ?><span><?= icon('play') ?><?= e(format_duration($module['duration'])) ?></span><?php endif; ?>
                    <?php if ($module['completed_date'] !== null): ?>
                        <span><?= icon('check') ?>Completed <?= e(format_date($module['completed_date'])) ?></span>
                    <?php elseif ($module['due_date'] !== null): ?>
                        <span><?= icon('calendar') ?>Due <?= e(format_date($module['due_date'])) ?></span>
                    <?php endif; ?>
                </p>
                <div class="module-progress">
                    <progress class="progress" max="100" value="<?= e($percent) ?>" aria-label="Progress: <?= e($module['title']) ?>"></progress>
                    <span><?= e($percent) ?>%</span>
                </div>
                <a class="btn btn-block <?= $module['quiz_passed'] ? 'btn-secondary' : 'btn-primary' ?>" href="<?= e(url('employee/module.php?id=' . $module['module_id'])) ?>"
                    aria-label="<?= $module['quiz_passed'] ? 'Review' : ($percent ? 'Continue' : 'Start') ?> <?= e($module['title']) ?>"><?= $module['quiz_passed'] ? 'Review' : ($percent ? 'Continue' : 'Start') ?></a>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php endforeach;
page_end();
