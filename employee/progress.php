<?php
// Module 6, Progress monitoring: the employee's own progress and quiz history.
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
$user = require_role([ROLE_EMPLOYEE]);

// SECURITY: the user id is the logged-in employee's own, from the session. There is no
// id in the URL, so there is nothing to change to see someone else's results.
$modules  = employee_modules($user['user_id']);
$attempts = employee_attempts($user['user_id']);

$completed = count(array_filter($modules, fn (array $module): bool => (bool) $module['quiz_passed']));
$average   = $attempts ? (int) round(array_sum(array_column($attempts, 'score')) / count($attempts)) : null; // same as the SME reports
$overdue   = count(array_filter($modules, fn (array $module): bool => learning_status($module)[0] === 'overdue'));

page_start('My progress', 'progress', 'Your training and quiz results');

if (!$modules): ?>
<section class="card">
    <div class="empty">
        <?= icon('chart') ?>
        <h2>No modules assigned yet</h2>
        <p>Your progress appears here once your administrator assigns you training.</p>
        <a class="btn btn-primary" href="<?= e(url('employee/dashboard.php')) ?>"><?= icon('book') ?>Go to My learning</a>
    </div>
</section>
<?php else: ?>
<div class="stats">
    <?php
    $percent = percent($completed, count($modules));
    stat_card('Modules completed', "$completed of " . count($modules), $percent . '% of your training', $percent === 100 ? 'good' : '', 'circle-check');
    stat_card('Average quiz score', $average === null ? '–' : "$average%", $attempts ? (count($attempts) === 1 ? 'From 1 quiz attempt' : 'From ' . count($attempts) . ' quiz attempts') : 'No quizzes taken yet', '', 'award');
    stat_card('Overdue', (string) $overdue, $overdue === 1 ? 'Module past its due date' : 'Modules past their due date', $overdue > 0 ? 'warning' : '', 'clock');
    ?>
</div>

<div class="stack">
    <section class="card">
        <div class="card-header"><h2>My modules</h2></div>
        <?php module_progress_table($modules); ?>
    </section>

    <section class="card">
        <div class="card-header"><h2>Quiz history</h2></div>
        <?php if (!$attempts): ?>
            <div class="empty">
                <?= icon('check') ?>
                <h3>No quizzes taken yet</h3>
                <p>Open a module from My learning and take its quiz. Your results will be listed here.</p>
                <a class="btn btn-primary" href="<?= e(url('employee/dashboard.php')) ?>"><?= icon('book') ?>Go to My learning</a>
            </div>
        <?php else: attempts_table($attempts, true); endif; ?>
    </section>
</div>
<?php endif;
page_end();
