<?php
// Module 5, Quizzes: the employee answers the quiz of an assigned module.
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role([ROLE_EMPLOYEE]);

$module = require_assigned_module($_GET['id'] ?? null);
$back = 'employee/module.php?id=' . $module['module_id'];

if (!$module['video_watched']) {
    flash('error', 'Please watch the whole video to unlock the quiz.');
    redirect($back);
}
if ($module['quiz_passed'] || $module['question_count'] === 0) {
    redirect($back);
}

// SECURITY: correct_option is deliberately NOT selected here, so the right answers
// never reach the browser, not even in the page source.
$questions = query(
    'SELECT question_id, question_text, option_a, option_b, option_c, option_d
     FROM question WHERE quiz_id = ? ORDER BY question_id',
    [$module['quiz_id']]
)->fetchAll();

$answers = [];
$missing = [];

if (is_post()) {
    $posted = is_array($_POST['answers'] ?? null) ? $_POST['answers'] : [];
    foreach ($questions as $question) {
        $id = $question['question_id'];
        $letter = $posted[$id] ?? null;
        // Only A to D is accepted, and only if that question has that option.
        if (is_string($letter) && in_array($letter, OPTION_LETTERS, true) && isset(question_options($question)[$letter])) {
            $answers[$id] = $letter;
        } else {
            $missing[$id] = true;
        }
    }
    if (!$missing) {
        $attemptId = mark_quiz($module, $answers);
        redirect($attemptId === null ? $back : 'employee/result.php?id=' . $attemptId);
    }
}

page_start($module['quiz_title'], 'learning', count($questions) . ' questions, pass mark ' . $module['pass_mark'] . '%');
?>
<a class="back-link" href="<?= e(url($back)) ?>"><?= icon('back') ?>Back to video</a>
<form class="quiz" method="post" data-submit-once>
    <?= csrf_field() ?>
    <?php if ($missing): ?><div class="alert alert-danger" role="alert">Please answer every question before you submit.</div><?php endif; ?>
    <?php foreach ($questions as $i => $question): $id = $question['question_id']; ?>
        <fieldset class="card quiz-question<?= isset($missing[$id]) ? ' has-error' : '' ?>">
            <legend><span class="quiz-number">Question <?= $i + 1 ?> of <?= count($questions) ?></span><?= e($question['question_text']) ?></legend>
            <?php if (isset($missing[$id])): ?><p class="field-error">Choose an answer.</p><?php endif; ?>
            <div class="quiz-options">
                <?php foreach (question_options($question) as $letter => $text): ?>
                    <label class="quiz-option">
                        <input type="radio" name="answers[<?= e($id) ?>]" value="<?= e($letter) ?>" required<?= ($answers[$id] ?? '') === $letter ? ' checked' : '' ?>>
                        <span><?= e($text) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>
    <?php endforeach; ?>
    <button class="btn btn-primary btn-large" type="submit">Submit answers</button>
</form>
<?php
page_end();
