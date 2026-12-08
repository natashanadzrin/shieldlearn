<?php
// Modules 4 and 5: preview a module's video and manage its quiz questions.
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role([ROLE_PLATFORM_ADMIN]);

$module = require_module($_GET['id'] ?? null);
$self = 'platform/module_view.php?id=' . $module['module_id'];
$locked = quiz_is_locked($module['quiz_id']);

if (is_post() && post_string('action') === 'delete_question') {
    $questionId = positive_int($_POST['question_id'] ?? null);
    if ($locked) {
        flash('error', 'This quiz is locked because employees have taken it.');
    } elseif ($questionId && query('DELETE FROM question WHERE question_id = ? AND quiz_id = ?', [$questionId, $module['quiz_id']])->rowCount()) {
        update_question_count($module['quiz_id']);
        audit('question_deleted', "Module: {$module['title']}");
        flash('success', 'Question deleted.');
    }
    redirect($self);
}

$questions = query('SELECT * FROM question WHERE quiz_id = ? ORDER BY question_id', [$module['quiz_id']])->fetchAll();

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
                <h2>Quiz</h2>
                <p class="muted">Pass mark <?= e($module['pass_mark']) ?>%</p>
            </div>
            <?php if (!$locked): ?>
                <a class="btn btn-primary" href="<?= e(url('platform/question_form.php?module_id=' . $module['module_id'])) ?>"><?= icon('plus') ?>Add question</a>
            <?php endif; ?>
        </div>
        <?php if ($locked): ?>
            <p class="notice"><?= icon('lock') ?>Employees have taken this quiz, so its questions are locked to keep their results accurate.</p>
        <?php endif; ?>
        <?php if (!$questions): ?>
            <div class="empty">
                <h3>No questions yet</h3>
                <p>SMEs can assign this module once it has at least one question.</p>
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
                        <?php if (!$locked): ?>
                            <div class="question-actions">
                                <a class="btn btn-small btn-secondary" href="<?= e(url('platform/question_form.php?module_id=' . $module['module_id'] . '&id=' . $question['question_id'])) ?>" aria-label="Edit question <?= $i + 1 ?>">Edit</a>
                                <form method="post" action="<?= e(url($self)) ?>"
                                    data-confirm-title="Delete question <?= $i + 1 ?>?"
                                    data-confirm-text="The question is removed from this quiz."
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
