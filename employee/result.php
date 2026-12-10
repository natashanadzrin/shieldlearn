<?php
// Module 5, Quizzes: the result of one attempt.
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
$user = require_role([ROLE_EMPLOYEE]);

// SECURITY (IDOR): the attempt must belong to the logged-in employee, whatever id is in the URL.
$attemptId = positive_int($_GET['id'] ?? null);
$attempt = $attemptId ? query(
    'SELECT t.attempt_id, t.score, t.status, q.pass_mark, q.module_id, m.title
     FROM attempt t JOIN quiz q ON q.quiz_id = t.quiz_id JOIN module m ON m.module_id = q.module_id
     WHERE t.attempt_id = ? AND t.user_id = ?',
    [$attemptId, $user['user_id']]
)->fetch() : false;
if (!$attempt) {
    deny_access('Tried to open quiz attempt id ' . ($attemptId ?? 'invalid') . ', which is not theirs');
}

// Shows which answers were right or wrong. The correct option itself is never selected.
$answers = query(
    'SELECT x.question_text, x.option_a, x.option_b, x.option_c, x.option_d, w.selected_option, w.is_correct
     FROM attempt_answer w JOIN question x ON x.question_id = w.question_id
     WHERE w.attempt_id = ? ORDER BY w.answer_id',
    [$attempt['attempt_id']]
)->fetchAll();
$correct = array_sum(array_column($answers, 'is_correct'));
$passed  = $attempt['status'] === 'passed';

page_start('Quiz result', 'learning', $attempt['title']);
?>
<div class="stack quiz">
    <section class="card result <?= $passed ? 'is-passed' : 'is-failed' ?>">
        <?= status_badge($attempt['status']) ?>
        <?php // The ring's filled length is an SVG attribute (pathLength="100"), so no style attribute is needed. ?>
        <div class="score-ring" role="img" aria-label="Score <?= e($attempt['score']) ?>%">
            <svg viewBox="0 0 120 120" aria-hidden="true" focusable="false">
                <circle class="ring-track" cx="60" cy="60" r="52" pathLength="100"/>
                <?php if ($attempt['score'] > 0): ?>
                    <circle class="ring-value" cx="60" cy="60" r="52" pathLength="100" stroke-dasharray="100" stroke-dashoffset="<?= e(100 - $attempt['score']) ?>"/>
                <?php endif; ?>
            </svg>
            <p class="result-score"><?= e($attempt['score']) ?>%</p>
            <?php if ($passed): ?><span class="burst" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></span><?php endif; ?>
        </div>
        <h2><?= $passed ? 'Well done, you passed' : 'Not quite there yet' ?></h2>
        <p class="muted"><?= e($correct) ?> of <?= count($answers) ?> correct. The pass mark is <?= e($attempt['pass_mark']) ?>%.</p>
        <div class="result-actions">
            <?php if ($passed): ?>
                <a class="btn btn-primary" href="<?= e(url('employee/dashboard.php')) ?>">Back to my learning</a>
            <?php else: ?>
                <a class="btn btn-secondary" href="<?= e(url('employee/module.php?id=' . $attempt['module_id'])) ?>">Watch the video again</a>
                <a class="btn btn-primary" href="<?= e(url('employee/quiz.php?id=' . $attempt['module_id'])) ?>">Try again</a>
            <?php endif; ?>
        </div>
    </section>
    <section class="card">
        <div class="card-header"><h2>Your answers</h2></div>
        <ol class="answer-list">
            <?php foreach ($answers as $i => $answer): ?>
                <li class="<?= $answer['is_correct'] ? 'is-right' : 'is-wrong' ?>">
                    <?= icon($answer['is_correct'] ? 'check' : 'close') ?>
                    <div>
                        <p class="question-title"><?= $i + 1 ?>. <?= e($answer['question_text']) ?></p>
                        <p class="muted"><?= $answer['is_correct'] ? 'Correct' : 'Incorrect' ?>: <?= e(question_options($answer)[$answer['selected_option']] ?? '') ?></p>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>
    </section>
</div>
<?php
page_end();
