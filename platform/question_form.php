<?php
// Module 5, Quizzes: add a question to a module's question bank, or edit one (&id=...).
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role([ROLE_PLATFORM_ADMIN]);

$module = require_module($_GET['module_id'] ?? null);
$back = 'platform/module_view.php?id=' . $module['module_id'];
$question = null;
if (isset($_GET['id'])) {
    $questionId = positive_int($_GET['id']);
    $question = $questionId
        ? query('SELECT * FROM question WHERE question_id = ? AND quiz_id = ?', [$questionId, $module['quiz_id']])->fetch()
        : false;
    if (!$question) {
        show_error_page(404);
    }
    // A question in someone's results stays as it was, so their result keeps its meaning.
    if (question_is_used($question['question_id'])) {
        flash('error', 'This question is in employees\' results, so it cannot be changed.');
        redirect($back);
    }
}

$fields = ['question_text', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_option'];
$values = [];
foreach ($fields as $field) {
    $values[$field] = is_post() ? post_string($field) : (string) ($question[$field] ?? '');
}
$errors = [];

if (is_post()) {
    $textLength = mb_strlen($values['question_text']);
    if ($textLength < 5 || $textLength > 1000) {
        $errors['question_text'] = 'The question must be between 5 and 1000 characters.';
    }
    foreach (['option_a', 'option_b', 'option_c', 'option_d'] as $field) {
        if (mb_strlen($values[$field]) > 255) {
            $errors[$field] = 'Use 255 characters or fewer.';
        }
    }
    foreach (['option_a', 'option_b'] as $field) {
        if ($values[$field] === '') {
            $errors[$field] = 'Enter this answer.';
        }
    }
    if ($values['option_d'] !== '' && $values['option_c'] === '') {
        $errors['option_c'] = 'Fill in answer C before answer D.';
    }
    // SECURITY: only A, B, C or D is accepted, and it must be an answer that was filled in.
    $letter = $values['correct_option'];
    if (!in_array($letter, OPTION_LETTERS, true)) {
        $errors['correct_option'] = 'Choose the correct answer.';
    } elseif ($values['option_' . strtolower($letter)] === '') {
        $errors['correct_option'] = "Answer $letter is empty, so it cannot be the correct one.";
    }

    if (!$errors) {
        $data = array_map(fn (string $value): ?string => $value === '' ? null : $value, array_values($values));
        if ($question) {
            query(
                'UPDATE question SET question_text = ?, option_a = ?, option_b = ?, option_c = ?, option_d = ?, correct_option = ?
                 WHERE question_id = ?',
                [...$data, $question['question_id']]
            );
        } else {
            query(
                'INSERT INTO question (question_text, option_a, option_b, option_c, option_d, correct_option, quiz_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                [...$data, $module['quiz_id']]
            );
        }
        audit($question ? 'question_updated' : 'question_added', "Module: {$module['title']}");
        flash('success', $question ? 'Question saved.' : 'Question added.');
        redirect($back);
    }
}

page_start($question ? 'Edit question' : 'Add question', 'modules', $module['title']);
?>
<a class="back-link" href="<?= e(url($back)) ?>"><?= icon('back') ?>Back to module</a>
<form class="card form-card" method="post">
    <?= csrf_field() ?>
    <div class="form-section">
        <?php
        form_field('question_text', 'Question', ['type' => 'textarea', 'rows' => 3, 'maxlength' => 1000, 'value' => $values['question_text'], 'error' => $errors['question_text'] ?? null]);
        foreach (OPTION_LETTERS as $letter) {
            $field = 'option_' . strtolower($letter);
            form_field($field, "Answer $letter", ['required' => $letter < 'C', 'maxlength' => 255, 'value' => $values[$field], 'error' => $errors[$field] ?? null]);
        }
        form_field('correct_option', 'Correct answer', [
            'type' => 'select', 'choices' => array_combine(OPTION_LETTERS, OPTION_LETTERS),
            'value' => $values['correct_option'], 'error' => $errors['correct_option'] ?? null,
        ]);
        ?>
    </div>
    <div class="form-actions">
        <a class="btn btn-secondary" href="<?= e(url($back)) ?>">Cancel</a>
        <button class="btn btn-primary" type="submit"><?= $question ? 'Save question' : 'Add question' ?></button>
    </div>
</form>
<?php
page_end();
