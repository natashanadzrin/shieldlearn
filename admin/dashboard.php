<?php
// Modules 6 and 7: the SME Administrator's dashboard. Team figures, a progress table
// per employee and a chart of the average score per topic.
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role([ROLE_SME_ADMIN]);

// Every figure on this page comes from includes/reports.php, which only ever reads
// the session's own tenant.
$summary = team_summary();
$team    = team_progress();
$topics  = topic_scores();

page_start('Dashboard', 'dashboard', 'How your team is doing');
?>
<div class="stats">
    <?php
    // Completion colour: amber under 50%, green from 80%.
    $completionTone = $summary['completion'] === null ? '' : ($summary['completion'] < 50 ? 'low' : ($summary['completion'] >= 80 ? 'good' : ''));
    $scoreTone      = $summary['average_score'] === null ? '' : ($summary['average_score'] < 50 ? 'low' : ($summary['average_score'] >= 80 ? 'good' : ''));
    stat_card('Employees', (string) $summary['employees'], 'Active accounts', '', 'users');
    stat_card(
        'Completion rate',
        $summary['completion'] === null ? '–' : $summary['completion'] . '%',
        $summary['assigned'] ? "{$summary['completed']} of {$summary['assigned']} assigned modules completed" : 'No training assigned yet',
        $completionTone,
        'circle-check'
    );
    stat_card(
        'Average quiz score',
        $summary['average_score'] === null ? '–' : $summary['average_score'] . '%',
        $summary['attempts'] ? ($summary['attempts'] === 1 ? 'From 1 quiz attempt' : "From {$summary['attempts']} quiz attempts") : 'No quizzes taken yet',
        $scoreTone,
        'award'
    );
    stat_card(
        'Overdue',
        (string) $summary['overdue'],
        $summary['overdue'] === 1 ? 'Module past its due date' : 'Modules past their due date',
        $summary['overdue'] > 0 ? 'warning' : 'good',
        'clock'
    );
    ?>
</div>

<div class="stack">
    <section class="card">
        <div class="card-header">
            <div>
                <h2>Average score by topic</h2>
                <p class="card-subtitle">Lowest first. Topics at the top need more training.</p>
            </div>
            <a class="btn btn-secondary" href="<?= e(url('admin/reports.php')) ?>">Full report</a>
        </div>
        <?php if (!$topics): ?>
            <div class="empty">
                <?= icon('chart') ?>
                <h3>No quiz results yet</h3>
                <p>Scores appear here once your employees take their first quiz.</p>
                <a class="btn btn-primary" href="<?= e(url('admin/training.php')) ?>"><?= icon('play') ?>Assign training</a>
            </div>
        <?php else: ?>
            <div class="card-body"><?php score_chart($topics); ?></div>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="card-header">
            <h2>Employee progress</h2>
            <a class="btn btn-secondary" href="<?= e(url('admin/training.php')) ?>"><?= icon('play') ?>Assign training</a>
        </div>
        <?php if (!$team): ?>
            <div class="empty">
                <?= icon('users') ?>
                <h3>No employees yet</h3>
                <p>Add your employees, then assign them training to follow their progress here.</p>
                <a class="btn btn-primary" href="<?= e(url('admin/employee_create.php')) ?>"><?= icon('plus') ?>Add employee</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Employee</th>
                            <th scope="col" class="num">Assigned</th>
                            <th scope="col">Completed</th>
                            <th scope="col" class="num">Average score</th>
                            <th scope="col">Overdue</th>
                            <th scope="col">Last quiz</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($team as $row): ?>
                        <tr>
                            <td class="strong"><a href="<?= e(url('admin/employee_view.php?id=' . $row['user_id'])) ?>"><?= e($row['full_name']) ?></a></td>
                            <td class="num" data-label="Assigned"><?= e($row['assigned']) ?></td>
                            <td data-label="Completed"><?= completion_bar($row['completion'], 'Modules completed by ' . $row['full_name']) ?></td>
                            <td class="num" data-label="Average score"><?= percent_text($row['average_score'], 'No quizzes yet') ?></td>
                            <td data-label="Overdue"><?= $row['overdue'] ? '<span class="badge badge-danger">' . e($row['overdue']) . ' overdue</span>' : percent_text(null) ?></td>
                            <td class="nowrap" data-label="Last quiz"><?= $row['last_attempt'] ? e(format_date($row['last_attempt'])) : percent_text(null, 'No quizzes yet') ?></td>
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
