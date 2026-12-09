<?php
// Module 5, Quizzes: the employee answers the quiz of an assigned module. Each attempt
// shows a random set of questions from the module's question bank.
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role([ROLE_EMPLOYEE]);

$module = require_assigned_module($_GET['id'] ?? null);
$back = 'employee/module.php?id=' . $module['module_id'];
if ($module['quiz_passed'] || !quiz_is_ready($module)) {
    redirect($back);
}

// SECURITY: correct_option is deliberately NOT selected here, so the right answers
// never reach the browser, not even in the page source.
$bank = query(
    'SELECT question_id, question_text, option_a, option_b, option_c, option_d
     FROM question WHERE quiz_id = ?',
    [$module['quiz_id']]
)->fetchAll(PDO::FETCH_UNIQUE);
$draw = quiz_draw($module, $bank);

$chosen  = [];  // question_id => shown letter, to tick the answers again after an error
$answers = [];  // question_id => real letter, for marking
$missing = [];

if (is_post()) {
    $posted = is_array($_POST['answers'] ?? null) ? $_POST['answers'] : [];
    // Only the drawn questions count. Answers to other questions are ignored.
    foreach ($draw as $id => $letters) {
        $shown = $posted[$id] ?? null;
        if (is_string($shown) && isset($letters[$shown])) {
            $chosen[$id] = $shown;
            $answers[$id] = $letters[$shown];
        } else {
            $missing[$id] = true;
        }
    }
    if (!$missing) {
        $attemptId = mark_quiz($module, $answers);
        redirect($attemptId === null ? $back : 'employee/result.php?id=' . $attemptId);
    }
}

$total = count($draw);
page_start($module['quiz_title'], 'learning', "$total questions, pass mark {$module['pass_mark']}%");
?>
<a class="back-link" href="<?= e(url($back)) ?>"><?= icon('back') ?>Back to video</a>
<form class="quiz" method="post" data-submit-once>
    <?= csrf_field() ?>
    <?php if ($missing): ?><div class="alert alert-danger" role="alert">Please answer every question before you submit.</div><?php endif; ?>
    <?php $number = 0; foreach ($draw as $id => $letters): $number++; $options = question_options($bank[$id]); ?>
        <fieldset class="card quiz-question<?= isset($missing[$id]) ? ' has-error' : '' ?>">
            <legend><span class="quiz-number">Question <?= $number ?> of <?= $total ?></span><?= e($bank[$id]['question_text']) ?></legend>
            <?php if (isset($missing[$id])): ?><p class="field-error">Choose an answer.</p><?php endif; ?>
            <div class="quiz-options">
                <?php foreach ($letters as $shown => $real): ?>
                    <label class="quiz-option">
                        <input type="radio" name="answers[<?= e($id) ?>]" value="<?= e($shown) ?>" required<?= ($chosen[$id] ?? '') === $shown ? ' checked' : '' ?>>
                        <span><?= e($options[$real]) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>
    <?php endforeach; ?>
    <button class="btn btn-primary btn-large" type="submit">Submit answers</button>
</form>
<?php
page_end();
