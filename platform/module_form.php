<?php
// Module 4, Training modules: upload a new module, or edit one (?id=...) and replace its video.
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role([ROLE_PLATFORM_ADMIN]);

$module = isset($_GET['id']) ? require_module($_GET['id']) : null;
$passMarkLocked = $module && quiz_is_locked($module['quiz_id']);
$errors = [];
$values = [
    'title'       => $module['title'] ?? '',
    'topic'       => $module['topic'] ?? '',
    'description' => $module['description'] ?? '',
    'pass_mark'   => $module['pass_mark'] ?? 50,
    'question_count' => $module['question_count'] ?? 10,
];

if (is_post()) {
    $values = [
        'title'       => post_string('title'),
        'topic'       => post_string('topic'),
        'description' => post_string('description'),
        'pass_mark'   => $passMarkLocked ? $module['pass_mark'] : post_string('pass_mark'),
        'question_count' => post_string('question_count'),
    ];
    $file = $_FILES['video'] ?? null;
    $hasFile = is_array($file) && ($file['error'] ?? null) !== UPLOAD_ERR_NO_FILE;
    $passMark = positive_int($values['pass_mark']);
    $questionCount = positive_int($values['question_count']);

    $errors = array_filter([
        'title'       => validate_name($values['title'], 'Title', 150),
        'topic'       => isset(TOPICS[$values['topic']]) ? null : 'Choose a topic.',
        'description' => mb_strlen($values['description']) > 2000 ? 'Use 2000 characters or fewer.' : null,
        'pass_mark'   => $passMark !== null && $passMark <= 100 ? null : 'Enter a whole number from 1 to 100.',
        'question_count' => $questionCount !== null && $questionCount <= MAX_QUESTIONS_PER_ATTEMPT ? null : 'Enter a whole number from 1 to ' . MAX_QUESTIONS_PER_ATTEMPT . '.',
        // A new module needs a video. When editing, no file means "keep the current video".
        'video'       => $hasFile || !$module ? validate_video($file) : null,
    ]);

    if (!$errors) {
        $description = $values['description'] === '' ? null : $values['description'];
        [$videoName, $duration] = $hasFile ? store_video($file) : [$module['video_path'], $module['duration']];
        $pdo = db();
        $pdo->beginTransaction();
        try {
            if ($module) {
                $moduleId = $module['module_id'];
                query(
                    'UPDATE module SET title = ?, topic = ?, description = ?, video_path = ?, duration = ? WHERE module_id = ?',
                    [$values['title'], $values['topic'], $description, $videoName, $duration, $moduleId]
                );
                query('UPDATE quiz SET pass_mark = ?, question_count = ? WHERE quiz_id = ?', [$passMark, $questionCount, $module['quiz_id']]);
            } else {
                query(
                    'INSERT INTO module (title, topic, description, video_path, duration) VALUES (?, ?, ?, ?, ?)',
                    [$values['title'], $values['topic'], $description, $videoName, $duration]
                );
                $moduleId = (int) $pdo->lastInsertId();
                query(
                    'INSERT INTO quiz (module_id, title, pass_mark, question_count) VALUES (?, ?, ?, ?)',
                    [$moduleId, mb_substr($values['title'] . ' quiz', 0, 150), $passMark, $questionCount]
                );
            }
            audit($module ? 'module_updated' : 'module_uploaded', $values['title'] . ($module && $hasFile ? ' (new video)' : ''));
            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            if ($hasFile && ($path = video_file($videoName)) !== null) {
                unlink($path); // do not leave a video that no module uses
            }
            throw $ex;
        }
        if ($module && $hasFile && ($oldPath = video_file($module['video_path'])) !== null) {
            unlink($oldPath);
        }
        flash('success', $module ? 'Module saved.' : 'Module uploaded. Now add questions to its quiz bank.');
        redirect('platform/module_view.php?id=' . $moduleId);
    }
}

$back = $module ? 'platform/module_view.php?id=' . $module['module_id'] : 'platform/modules.php';
page_start($module ? 'Edit module' : 'Upload module', 'modules', $module['title'] ?? '');
?>
<a class="back-link" href="<?= e(url($back)) ?>"><?= icon('back') ?><?= $module ? 'Back to module' : 'All modules' ?></a>
<form class="card form-card" method="post" enctype="multipart/form-data" data-upload-form>
    <?= csrf_field() ?>
    <div class="form-section">
        <?php
        form_field('title', 'Title', ['value' => $values['title'], 'maxlength' => 150, 'error' => $errors['title'] ?? null]);
        form_field('topic', 'Topic', ['type' => 'select', 'choices' => TOPICS, 'value' => $values['topic'], 'error' => $errors['topic'] ?? null]);
        form_field('description', 'Description', ['type' => 'textarea', 'required' => false, 'maxlength' => 2000, 'value' => $values['description'], 'error' => $errors['description'] ?? null]);
        form_field('video', $module ? 'Replace video' : 'Video', [
            'type' => 'file', 'required' => !$module, 'accept' => 'video/mp4,video/webm', 'data-max-bytes' => MAX_VIDEO_BYTES,
            'hint' => 'MP4 or WebM, up to 100 MB.', 'error' => $errors['video'] ?? null,
        ]);
        form_field('question_count', 'Questions per attempt', [
            'type' => 'number', 'min' => 1, 'max' => MAX_QUESTIONS_PER_ATTEMPT, 'value' => $values['question_count'],
            'hint' => 'Each attempt draws this many questions at random from the question bank.', 'error' => $errors['question_count'] ?? null,
        ]);
        if ($passMarkLocked) {
            echo '<p class="field-hint">The pass mark is locked because employees have taken this quiz.</p>';
        } else {
            form_field('pass_mark', 'Quiz pass mark (%)', ['type' => 'number', 'min' => 1, 'max' => 100, 'value' => $values['pass_mark'], 'error' => $errors['pass_mark'] ?? null]);
        }
        ?>
    </div>
    <div class="form-actions">
        <a class="btn btn-secondary" href="<?= e(url($back)) ?>">Cancel</a>
        <button class="btn btn-primary" type="submit"><?= $module ? 'Save module' : 'Upload module' ?></button>
    </div>
</form>
<?php
page_end();
