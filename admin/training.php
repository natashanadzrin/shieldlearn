<?php
// Module 4, Training modules: the SME Administrator chooses a module to assign.
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role([ROLE_SME_ADMIN]);

// Modules are shared by all SMEs, but the number of assignments counts this tenant only.
// A module can be assigned once its question bank has enough questions for one attempt.
$modules = query(
    'SELECT m.module_id, m.title, m.topic, m.description, m.duration, q.question_count,
            (SELECT COUNT(*) FROM assignment a WHERE a.module_id = m.module_id AND a.tenant_id = ?) AS assigned_count
     FROM module m JOIN quiz q ON q.module_id = m.module_id
     WHERE q.question_count > 0
       AND (SELECT COUNT(*) FROM question x WHERE x.quiz_id = q.quiz_id) >= q.question_count
     ORDER BY m.title',
    [current_tenant_id()]
)->fetchAll();

page_start('Assign training', 'training', 'Choose a module for your team');
?>
<?php if (!$modules): ?>
    <section class="card">
        <div class="empty">
            <?= icon('play') ?>
            <h2>No training modules yet</h2>
            <p>Modules appear here once ShieldLearn publishes them.</p>
        </div>
    </section>
<?php else: ?>
    <div class="module-grid">
        <?php foreach ($modules as $module): ?>
            <article class="card module-card">
                <?= module_thumb($module['topic']) ?>
                <p class="module-topic"><?= e(topic_label($module['topic'])) ?></p>
                <h2><?= e($module['title']) ?></h2>
                <p class="module-text"><?= e($module['description']) ?></p>
                <p class="module-meta">
                    <?php if ($module['duration'] !== null): ?><span><?= icon('play') ?><?= e(format_duration($module['duration'])) ?></span><?php endif; ?>
                    <span><?= icon('users') ?><?= e($module['assigned_count']) ?> assigned</span>
                </p>
                <a class="btn btn-primary btn-block" href="<?= e(url('admin/assign.php?id=' . $module['module_id'])) ?>"
                    aria-label="Assign <?= e($module['title']) ?>">Assign</a>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php
page_end();
