<?php
// Module 4, Training modules: the Platform Administrator's list of modules.
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role([ROLE_PLATFORM_ADMIN]);

$modules = query(
    'SELECT m.module_id, m.title, m.topic, m.duration, m.created_at, q.pass_mark, q.question_count,
            (SELECT COUNT(*) FROM question x WHERE x.quiz_id = q.quiz_id) AS bank_size
     FROM module m JOIN quiz q ON q.module_id = m.module_id ORDER BY m.title'
)->fetchAll();

$count = count($modules);
page_start('Training modules', 'modules', $count === 1 ? '1 module' : "$count modules");
?>
<section class="card">
    <div class="card-header">
        <h2>All modules</h2>
        <a class="btn btn-primary" href="<?= e(url('platform/module_form.php')) ?>"><?= icon('plus') ?>Upload module</a>
    </div>
    <?php if (!$modules): ?>
        <div class="empty">
            <?= icon('play') ?>
            <h3>No modules yet</h3>
            <p>Upload a short video, then add questions to its quiz bank. SMEs can assign it once the bank has enough questions for one attempt.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Module</th>
                        <th scope="col">Topic</th>
                        <th scope="col" class="num">Length</th>
                        <th scope="col" class="num">Question bank</th>
                        <th scope="col" class="num">Per attempt</th>
                        <th scope="col" class="num">Pass mark</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($modules as $module): ?>
                    <tr>
                        <td class="strong"><a href="<?= e(url('platform/module_view.php?id=' . $module['module_id'])) ?>"><?= e($module['title']) ?></a></td>
                        <td data-label="Topic"><?= e(topic_label($module['topic'])) ?></td>
                        <td class="num" data-label="Length"><?= e(format_duration($module['duration'])) ?></td>
                        <td class="num" data-label="Question bank"><?= e($module['bank_size']) ?></td>
                        <td class="num" data-label="Per attempt"><?= e($module['question_count']) ?></td>
                        <td class="num" data-label="Pass mark"><?= e($module['pass_mark']) ?>%</td>
                        <td data-label="Status" class="nowrap"><?= status_badge(quiz_is_ready($module) ? 'ready' : 'needs questions') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php
page_end();
