<?php
// Modules 4 and 5: preview a module's video and manage its question bank.
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role([ROLE_PLATFORM_ADMIN]);

$module = require_module($_GET['id'] ?? null);
$self = 'platform/module_view.php?id=' . $module['module_id'];

if (is_post() && post_string('action') === 'delete_question') {
    $questionId = positive_int($_POST['question_id'] ?? null);
    if ($questionId && question_is_used($questionId)) {
        flash('error', 'This question is in employees\' results, so it cannot be deleted.');
    } elseif ($questionId && query('DELETE FROM question WHERE question_id = ? AND quiz_id = ?', [$questionId, $module['quiz_id']])->rowCount()) {
        audit('question_deleted', "Module: {$module['title']}");
        flash('success', 'Question deleted.');
    }
    redirect($self);
}

$questions = query(
    'SELECT x.*, EXISTS(SELECT 1 FROM attempt_answer w WHERE w.question_id = x.question_id) AS used
     FROM question x WHERE x.quiz_id = ? ORDER BY x.question_id',
    [$module['quiz_id']]
)->fetchAll();
$missing = $module['question_count'] - count($questions);

page_start($module['title'], 'modules', topic_label($module['topic']));
?>
<a class="back-link" href="<?= e(url('platform/modules.php')) ?>"><?= icon('back') ?>All modules</a>
<div class="stack">
    <section class="card">
        <div class="card-header">
            <h2>Video</h2>
            <a class="btn btn-secondary" href="<?= e(url('platform/module_form.php?id=' . $module['module_id'])) ?>">Edit module</a>
        </div>
        <div class="preview">
            <?php if (video_file($module['video_path']) !== null): ?>
                <video class="player" controls preload="metadata" src="<?= e(url('video.php?id=' . $module['module_id'])) ?>"></video>
            <?php else: ?>
                <div class="alert alert-danger">The video file is missing. Edit the module to upload it again.</div>
            <?php endif; ?>
            <div>
                <p class="prose"><?= e($module['description'] ?? 'No description.') ?></p>
                <p class="module-meta"><span><?= icon('play') ?><?= e(format_duration($module['duration'])) ?></span></p>
            </div>
        </div>
    </section>

    <section class="card">
        <div class="card-header">
            <div>
                <h2>Question bank</h2>
                <p class="muted"><?= count($questions) ?> questions. Each attempt draws <?= e($module['question_count']) ?> at random. Pass mark <?= e($module['pass_mark']) ?>%.</p>
            </div>
            <a class="btn btn-primary" href="<?= e(url('platform/question_form.php?module_id=' . $module['module_id'])) ?>"><?= icon('plus') ?>Add question</a>
        </div>
        <?php if ($missing > 0): ?>
            <p class="notice notice-warning">Add <?= $missing ?> more <?= $missing === 1 ? 'question' : 'questions' ?> before SMEs can assign this module.</p>
        <?php endif; ?>
        <?php if (!$questions): ?>
            <div class="empty">
                <h3>No questions yet</h3>
                <p>SMEs can assign this module once the bank has <?= e($module['question_count']) ?> questions.</p>
            </div>
        <?php else: ?>
            <ol class="question-list">
                <?php foreach ($questions as $i => $question): ?>
                    <li>
                        <p class="question-title"><?= $i + 1 ?>. <?= e($question['question_text']) ?></p>
                        <ul class="option-list">
                            <?php foreach (question_options($question) as $letter => $text): $isCorrect = $letter === $question['correct_option']; ?>
                                <li class="<?= $isCorrect ? 'is-correct' : '' ?>"><b><?= e($letter) ?></b><?= e($text) ?><?php if ($isCorrect): ?><span class="correct-tag"><?= icon('check') ?>Correct</span><?php endif; ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <?php if ($question['used']): ?>
                            <p class="question-lock"><?= icon('lock') ?>In employees' results, so it cannot be changed</p>
                        <?php else: ?>
                            <div class="question-actions">
                                <a class="btn btn-small btn-secondary" href="<?= e(url('platform/question_form.php?module_id=' . $module['module_id'] . '&id=' . $question['question_id'])) ?>" aria-label="Edit question <?= $i + 1 ?>">Edit</a>
                                <form method="post" action="<?= e(url($self)) ?>"
                                    data-confirm-title="Delete question <?= $i + 1 ?>?"
                                    data-confirm-text="The question is removed from the question bank."
                                    data-confirm-label="Delete question" data-confirm-style="btn-danger">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_question">
                                    <input type="hidden" name="question_id" value="<?= e($question['question_id']) ?>">
                                    <button class="btn btn-small btn-danger-outline" type="submit" aria-label="Delete question <?= $i + 1 ?>">Delete</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>
</div>
<?php
page_end();
