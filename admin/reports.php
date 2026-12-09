<?php
// Module 7, Reports: employee participation per module, and the topics and questions
// with the lowest scores (where the team needs more training). Own tenant only.
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role([ROLE_SME_ADMIN]);

$topics        = topic_scores();
$participation = module_participation();
$missed        = most_missed_questions();

page_start('Reports', 'reports', 'As of ' . date('j M Y, g:i a'));
?>
<div class="page-actions">
    <p class="muted">Figures count active employee accounts. The average score includes every quiz attempt, retakes too.</p>
    <button class="btn btn-secondary" type="button" data-print><?= icon('print') ?>Print report</button>
</div>

<div class="stack">
    <section class="card">
        <div class="card-header">
            <div>
                <h2>Topics needing more training</h2>
                <p class="card-subtitle">Average quiz score per topic, lowest first.</p>
            </div>
        </div>
        <?php if (!$topics): ?>
            <div class="empty">
                <?= icon('chart') ?>
                <h3>No quiz results yet</h3>
                <p>This report fills in once your employees take their first quiz.</p>
            </div>
        <?php else: ?>
            <div class="card-body"><?php score_chart($topics); ?></div>
            <div class="table-wrap">
                <table class="table">
                    <caption class="visually-hidden">Quiz results per topic</caption>
                    <thead>
                        <tr>
                            <th scope="col">Topic</th>
                            <th scope="col" class="num">Average score</th>
                            <th scope="col" class="num">Pass mark</th>
                            <th scope="col" class="num">Attempts</th>
                            <th scope="col" class="num">Attempts passed</th>
                            <th scope="col" class="num">Employees</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($topics as $topic): ?>
                        <tr>
                            <td class="strong"><?= e(topic_label($topic['topic'])) ?></td>
                            <td class="num" data-label="Average score"><?= e($topic['average_score']) ?>%</td>
                            <td class="num" data-label="Pass mark"><?= e($topic['pass_mark']) ?>%</td>
                            <td class="num" data-label="Attempts"><?= e($topic['attempts']) ?></td>
                            <td class="num" data-label="Attempts passed"><?= percent_text($topic['pass_rate']) ?></td>
                            <td class="num" data-label="Employees"><?= e($topic['employees']) ?></td>
                            <td data-label="Status"><?= status_badge($topic['needs_training'] ? 'needs training' : 'on track') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="card-header">
            <div>
                <h2>Participation by module</h2>
                <p class="card-subtitle">How many of the assigned employees have watched, taken the quiz and passed.</p>
            </div>
        </div>
        <?php if (!$participation): ?>
            <div class="empty">
                <?= icon('play') ?>
                <h3>No training assigned yet</h3>
                <p>Assign a module to your employees to see who takes part.</p>
                <a class="btn btn-primary" href="<?= e(url('admin/training.php')) ?>">Assign training</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <caption class="visually-hidden">Participation per training module</caption>
                    <thead>
                        <tr>
                            <th scope="col">Module</th>
                            <th scope="col" class="num">Assigned</th>
                            <th scope="col" class="num">Watched video</th>
                            <th scope="col" class="num">Took quiz</th>
                            <th scope="col">Completed</th>
                            <th scope="col" class="num">Overdue</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($participation as $row): ?>
                        <tr>
                            <td class="strong"><?= e($row['title']) ?><span class="cell-note"><?= e(topic_label($row['topic'])) ?></span></td>
                            <td class="num" data-label="Assigned"><?= e($row['assigned']) ?></td>
                            <td class="num" data-label="Watched video"><?= e($row['watched']) ?></td>
                            <td class="num" data-label="Took quiz"><?= e($row['attempted']) ?></td>
                            <td data-label="Completed"><?= completion_bar($row['completion'], 'Completed: ' . $row['title']) ?></td>
                            <td class="num" data-label="Overdue"><?= $row['overdue'] ? '<span class="badge badge-danger">' . e($row['overdue']) . '</span>' : e(0) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="card-header">
            <div>
                <h2>Questions answered wrong most often</h2>
                <p class="card-subtitle">Good points to go over with your team.</p>
            </div>
        </div>
        <?php if (!$missed): ?>
            <div class="empty">
                <?= icon('check') ?>
                <h3>Nothing to show yet</h3>
                <p>Questions appear here once someone answers one wrong.</p>
            </div>
        <?php else: ?>
            <ol class="missed-list">
                <?php foreach ($missed as $question): ?>
                    <li>
                        <p class="question-title"><?= e($question['question_text']) ?></p>
                        <p class="missed-meta">
                            <span class="module-topic"><?= e(topic_label($question['topic'])) ?></span>
                            <span><?= e($question['wrong']) ?> of <?= e($question['answered']) ?> <?= $question['answered'] === 1 ? 'answer' : 'answers' ?> wrong (<?= e($question['wrong_rate']) ?>%)</span>
                        </p>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>
</div>
<?php
page_end();
