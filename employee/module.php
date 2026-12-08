<?php
// Module 4: the employee watches an assigned video. The quiz unlocks afterwards.
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
$user = require_role([ROLE_EMPLOYEE]);

$module = require_assigned_module($_GET['id'] ?? null);
$watched = (bool) $module['video_watched'];
$passed  = (bool) $module['quiz_passed'];

// Remember when this employee first opened the video (checked in video_complete.php).
if (!$watched) {
    $_SESSION['video_started'][$module['module_id']] ??= time();
}

$attempts = query(
    'SELECT attempt_id, score, status, attempt_date FROM attempt WHERE quiz_id = ? AND user_id = ? ORDER BY attempt_id DESC',
    [$module['quiz_id'], $user['user_id']]
)->fetchAll();

page_start($module['title'], 'learning', topic_label($module['topic']), ['js/player.js']);
?>
<a class="back-link" href="<?= e(url('employee/dashboard.php')) ?>"><?= icon('back') ?>My learning</a>
<div class="stack">
    <section class="card">
        <?php if (video_file($module['video_path']) !== null): ?>
            <video class="player player-large" controls controlsList="nodownload noplaybackrate" disablePictureInPicture preload="metadata"
                src="<?= e(url('video.php?id=' . $module['module_id'])) ?>" aria-label="Video: <?= e($module['title']) ?>"<?= $watched ? '' : ' data-must-watch' ?>></video>
        <?php else: ?>
            <p class="notice">This video is not available right now. Please tell your administrator.</p>
        <?php endif; ?>
        <form method="post" action="<?= e(url('employee/video_complete.php')) ?>" data-watched-form hidden>
            <?= csrf_field() ?>
            <input type="hidden" name="module_id" value="<?= e($module['module_id']) ?>">
        </form>
        <div class="module-detail">
            <div>
                <?php if ($module['description'] !== null): ?><p class="prose"><?= e($module['description']) ?></p><?php endif; ?>
                <?php if ($module['due_date'] !== null && !$passed): ?>
                    <p class="module-meta"><span><?= icon('calendar') ?>Due <?= e(format_date($module['due_date'])) ?></span></p>
                <?php endif; ?>
            </div>
            <div class="module-next">
                <?php if ($passed): ?>
                    <p class="passed-note"><?= icon('check') ?>You passed this quiz</p>
                <?php elseif ($module['question_count'] === 0): ?>
                    <p class="muted">The quiz is not ready yet.</p>
                <?php elseif ($watched): ?>
                    <a class="btn btn-primary btn-large" href="<?= e(url('employee/quiz.php?id=' . $module['module_id'])) ?>"><?= $attempts ? 'Try the quiz again' : 'Take quiz' ?></a>
                    <p class="muted"><?= e($module['question_count']) ?> questions, pass mark <?= e($module['pass_mark']) ?>%</p>
                <?php else: ?>
                    <button class="btn btn-primary btn-large" type="button" disabled><?= icon('lock') ?>Take quiz</button>
                    <p class="muted">Watch the whole video to unlock the quiz.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <?php if ($attempts): ?>
        <section class="card">
            <div class="card-header"><h2>Your quiz results</h2></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th scope="col">Date</th><th scope="col" class="num">Score</th><th scope="col">Result</th><th scope="col"><span class="visually-hidden">Details</span></th></tr></thead>
                    <tbody>
                    <?php foreach ($attempts as $attempt): ?>
                        <tr>
                            <td class="strong"><?= e(date('j M Y, g:i a', strtotime($attempt['attempt_date']))) ?></td>
                            <td class="num" data-label="Score"><?= e($attempt['score']) ?>%</td>
                            <td data-label="Result"><?= status_badge($attempt['status']) ?></td>
                            <td class="actions"><a href="<?= e(url('employee/result.php?id=' . $attempt['attempt_id'])) ?>">View answers</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
</div>
<?php
page_end();
