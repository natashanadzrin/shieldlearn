<?php
// Module 6 (Progress monitoring) and Module 7 (Reports): the numbers behind the dashboards.
//
// SECURITY (tenant separation): every SME function below reads the tenant id from
// current_tenant_id() itself, so no page can ask for another tenant's figures, not even
// by mistake. progress and attempt have no tenant_id column, so they are tied to a
// tenant by joining through user.tenant_id.
//
// The same rules hold on every page, so the numbers always agree:
// - Only ACTIVE employee accounts are counted. A disabled employee's records are kept
//   (and still shown on their own employee page) but leave the team figures.
// - A module is completed when its quiz is passed.
// - A module is overdue when its due date has passed and the quiz is not passed yet.
// - The average score is the mean of ALL quiz attempts, retakes included, so a topic
//   that people fail before they pass shows up as a weak topic.
declare(strict_types=1);

/** Whole percentage, rounded down (like quiz scores), or null when there is nothing to count. */
function percent(int $part, int $whole): ?int
{
    return $whole > 0 ? intdiv($part * 100, $whole) : null;
}

/** Adds 'completion' (a percentage or null) to rows that have 'completed' and 'assigned'. */
function with_completion(array $rows): array
{
    foreach ($rows as &$row) {
        $row['completion'] = percent($row['completed'], $row['assigned']);
    }
    return $rows;
}

// ---- SME Administrator: own tenant only ----

/** Headline figures for the SME Administrator's dashboard. */
function team_summary(): array
{
    $tenantId = current_tenant_id();
    $summary = query(
        "SELECT COUNT(*) AS employees FROM `user` WHERE tenant_id = ? AND role = 'employee' AND status = 'active'",
        [$tenantId]
    )->fetch();
    $summary += query(
        "SELECT COUNT(*) AS assigned,
                COUNT(IF(p.quiz_passed = 1, 1, NULL)) AS completed,
                COUNT(IF(a.due_date < CURDATE() AND COALESCE(p.quiz_passed, 0) = 0, 1, NULL)) AS overdue
         FROM assignment a
         JOIN `user` u ON u.user_id = a.user_id AND u.status = 'active'
         LEFT JOIN progress p ON p.user_id = a.user_id AND p.module_id = a.module_id
         WHERE a.tenant_id = ?",
        [$tenantId]
    )->fetch();
    $summary += query(
        "SELECT COUNT(*) AS attempts, CAST(ROUND(AVG(t.score)) AS SIGNED) AS average_score
         FROM attempt t JOIN `user` u ON u.user_id = t.user_id
         WHERE u.tenant_id = ? AND u.status = 'active'",
        [$tenantId]
    )->fetch();
    $summary['completion'] = percent($summary['completed'], $summary['assigned']);
    return $summary;
}

/** One row per active employee: assigned, completed, overdue, average score, last quiz. */
function team_progress(): array
{
    return with_completion(query(
        "SELECT u.user_id, u.full_name,
                COUNT(a.assignment_id) AS assigned,
                COUNT(IF(p.quiz_passed = 1, 1, NULL)) AS completed,
                COUNT(IF(a.due_date < CURDATE() AND COALESCE(p.quiz_passed, 0) = 0, 1, NULL)) AS overdue,
                (SELECT CAST(ROUND(AVG(t.score)) AS SIGNED) FROM attempt t WHERE t.user_id = u.user_id) AS average_score,
                (SELECT MAX(t.attempt_date) FROM attempt t WHERE t.user_id = u.user_id) AS last_attempt
         FROM `user` u
         LEFT JOIN assignment a ON a.user_id = u.user_id AND a.tenant_id = u.tenant_id
         LEFT JOIN progress p ON p.user_id = a.user_id AND p.module_id = a.module_id
         WHERE u.tenant_id = ? AND u.role = 'employee' AND u.status = 'active'
         GROUP BY u.user_id, u.full_name
         ORDER BY u.full_name",
        [current_tenant_id()]
    )->fetchAll());
}

/**
 * Average quiz score per topic, LOWEST first: the topics that need more training.
 * A topic is flagged when its average is below the pass mark.
 */
function topic_scores(): array
{
    $topics = query(
        "SELECT m.topic,
                COUNT(*) AS attempts,
                COUNT(DISTINCT t.user_id) AS employees,
                COUNT(IF(t.status = 'passed', 1, NULL)) AS passed,
                CAST(ROUND(AVG(t.score)) AS SIGNED) AS average_score,
                CAST(ROUND(AVG(q.pass_mark)) AS SIGNED) AS pass_mark
         FROM attempt t
         JOIN `user` u ON u.user_id = t.user_id
         JOIN quiz q ON q.quiz_id = t.quiz_id
         JOIN module m ON m.module_id = q.module_id
         WHERE u.tenant_id = ? AND u.status = 'active'
         GROUP BY m.topic
         ORDER BY average_score, m.topic",
        [current_tenant_id()]
    )->fetchAll();
    foreach ($topics as &$topic) {
        $topic['pass_rate'] = percent($topic['passed'], $topic['attempts']);
        $topic['needs_training'] = $topic['average_score'] < $topic['pass_mark'];
    }
    return $topics;
}

/** Participation per assigned module: assigned, watched the video, took the quiz, passed, overdue. */
function module_participation(): array
{
    return with_completion(query(
        "SELECT m.module_id, m.title, m.topic,
                COUNT(*) AS assigned,
                COUNT(IF(p.video_watched = 1, 1, NULL)) AS watched,
                COUNT(took.user_id) AS attempted,
                COUNT(IF(p.quiz_passed = 1, 1, NULL)) AS completed,
                COUNT(IF(a.due_date < CURDATE() AND COALESCE(p.quiz_passed, 0) = 0, 1, NULL)) AS overdue
         FROM assignment a
         JOIN `user` u ON u.user_id = a.user_id AND u.status = 'active'
         JOIN module m ON m.module_id = a.module_id
         LEFT JOIN progress p ON p.user_id = a.user_id AND p.module_id = a.module_id
         LEFT JOIN (SELECT DISTINCT t.user_id, q.module_id FROM attempt t JOIN quiz q ON q.quiz_id = t.quiz_id) took
                ON took.user_id = a.user_id AND took.module_id = a.module_id
         WHERE a.tenant_id = ?
         GROUP BY m.module_id, m.title, m.topic
         ORDER BY m.title",
        [current_tenant_id()]
    )->fetchAll());
}

/** The five questions this team answers wrong most often (most wrong answers, then highest share wrong). */
function most_missed_questions(): array
{
    $questions = query(
        "SELECT x.question_id, x.question_text, m.topic,
                COUNT(*) AS answered,
                COUNT(IF(w.is_correct = 0, 1, NULL)) AS wrong
         FROM attempt_answer w
         JOIN attempt t ON t.attempt_id = w.attempt_id
         JOIN `user` u ON u.user_id = t.user_id
         JOIN question x ON x.question_id = w.question_id
         JOIN quiz q ON q.quiz_id = x.quiz_id
         JOIN module m ON m.module_id = q.module_id
         WHERE u.tenant_id = ? AND u.status = 'active'
         GROUP BY x.question_id, x.question_text, m.topic
         HAVING COUNT(IF(w.is_correct = 0, 1, NULL)) > 0
         ORDER BY COUNT(IF(w.is_correct = 0, 1, NULL)) DESC, COUNT(IF(w.is_correct = 0, 1, NULL)) / COUNT(*) DESC, x.question_id
         LIMIT 5",
        [current_tenant_id()]
    )->fetchAll();
    foreach ($questions as &$question) {
        $question['wrong_rate'] = percent($question['wrong'], $question['answered']);
    }
    return $questions;
}

// ---- One employee: the employee themself, or their own SME Administrator ----

/**
 * Per-module progress of one employee, with their best score and number of attempts.
 * SECURITY: the caller must already have checked who $userId is (the logged-in employee,
 * or require_own_employee()). The tenant check is repeated here as a second lock.
 */
function employee_modules(int $userId): array
{
    return query(
        'SELECT m.module_id, m.title, m.topic, a.assigned_date, a.due_date,
                p.progress_id IS NOT NULL AS started,
                COALESCE(p.video_watched, 0) AS video_watched,
                COALESCE(p.quiz_passed, 0) AS quiz_passed,
                p.completed_date,
                (SELECT MAX(t.score) FROM attempt t JOIN quiz q ON q.quiz_id = t.quiz_id
                  WHERE t.user_id = a.user_id AND q.module_id = a.module_id) AS best_score,
                (SELECT COUNT(*) FROM attempt t JOIN quiz q ON q.quiz_id = t.quiz_id
                  WHERE t.user_id = a.user_id AND q.module_id = a.module_id) AS attempts
         FROM assignment a
         JOIN module m ON m.module_id = a.module_id
         LEFT JOIN progress p ON p.user_id = a.user_id AND p.module_id = a.module_id
         WHERE a.user_id = ? AND a.tenant_id = ?
         ORDER BY p.quiz_passed = 1, a.due_date IS NULL, a.due_date, m.title',
        [$userId, current_tenant_id()]
    )->fetchAll();
}

/** Every quiz attempt of one employee, newest first. Same security rule as employee_modules(). */
function employee_attempts(int $userId): array
{
    return query(
        'SELECT t.attempt_id, t.score, t.status, t.attempt_date, m.title, m.topic
         FROM attempt t
         JOIN `user` u ON u.user_id = t.user_id
         JOIN quiz q ON q.quiz_id = t.quiz_id
         JOIN module m ON m.module_id = q.module_id
         WHERE t.user_id = ? AND u.tenant_id = ?
         ORDER BY t.attempt_date DESC, t.attempt_id DESC',
        [$userId, current_tenant_id()]
    )->fetchAll();
}

// ---- Platform Administrator: usage across all tenants ----
//
// PRIVACY: the Platform Administrator sees totals per SME and per module only, never the
// names or scores of individual employees. Those stay with each SME's own administrator.

function platform_summary(): array
{
    $summary = query(
        "SELECT COUNT(*) AS tenants, COUNT(IF(status = 'active', 1, NULL)) AS active_tenants FROM tenant"
    )->fetch();
    $summary += query(
        "SELECT COUNT(IF(role = 'employee', 1, NULL)) AS employees, COUNT(IF(role = 'sme_admin', 1, NULL)) AS sme_admins
         FROM `user` WHERE status = 'active'"
    )->fetch();
    $summary += query(
        'SELECT COUNT(*) AS modules,
                COUNT(IF(q.question_count > 0
                         AND (SELECT COUNT(*) FROM question x WHERE x.quiz_id = q.quiz_id) >= q.question_count, 1, NULL)) AS ready_modules
         FROM module m JOIN quiz q ON q.module_id = m.module_id'
    )->fetch();
    $summary += query(
        "SELECT COUNT(*) AS assigned, COUNT(IF(p.quiz_passed = 1, 1, NULL)) AS completed
         FROM assignment a
         JOIN `user` u ON u.user_id = a.user_id AND u.status = 'active'
         LEFT JOIN progress p ON p.user_id = a.user_id AND p.module_id = a.module_id"
    )->fetch();
    $summary += query(
        "SELECT COUNT(*) AS attempts, CAST(ROUND(AVG(t.score)) AS SIGNED) AS average_score
         FROM attempt t JOIN `user` u ON u.user_id = t.user_id WHERE u.status = 'active'"
    )->fetch();
    $summary['completion'] = percent($summary['completed'], $summary['assigned']);
    return $summary;
}

/** One row per SME: employees, training completion, quiz attempts and the last login. */
function tenant_usage(): array
{
    return with_completion(query(
        "SELECT t.tenant_id, t.name, t.status,
                COUNT(DISTINCT IF(u.role = 'employee', u.user_id, NULL)) AS employees,
                COUNT(a.assignment_id) AS assigned,
                COUNT(IF(p.quiz_passed = 1, 1, NULL)) AS completed,
                (SELECT COUNT(*) FROM attempt x JOIN `user` v ON v.user_id = x.user_id
                  WHERE v.tenant_id = t.tenant_id AND v.status = 'active') AS attempts,
                (SELECT CAST(ROUND(AVG(x.score)) AS SIGNED) FROM attempt x JOIN `user` v ON v.user_id = x.user_id
                  WHERE v.tenant_id = t.tenant_id AND v.status = 'active') AS average_score,
                (SELECT MAX(l.created_at) FROM audit_log l
                  WHERE l.tenant_id = t.tenant_id AND l.action = 'login_success') AS last_login
         FROM tenant t
         LEFT JOIN `user` u ON u.tenant_id = t.tenant_id AND u.status = 'active'
         LEFT JOIN assignment a ON a.user_id = u.user_id AND a.tenant_id = t.tenant_id
         LEFT JOIN progress p ON p.user_id = a.user_id AND p.module_id = a.module_id
         GROUP BY t.tenant_id, t.name, t.status
         ORDER BY t.name"
    )->fetchAll());
}

/** One row per module: how many SMEs use it, completion, attempts and average score. */
function module_usage(): array
{
    return with_completion(query(
        "SELECT m.module_id, m.title, m.topic,
                COUNT(DISTINCT a.tenant_id) AS tenants,
                COUNT(a.assignment_id) AS assigned,
                COUNT(IF(p.quiz_passed = 1, 1, NULL)) AS completed,
                (SELECT COUNT(*) FROM attempt x JOIN quiz q ON q.quiz_id = x.quiz_id
                  JOIN `user` v ON v.user_id = x.user_id AND v.status = 'active'
                  WHERE q.module_id = m.module_id) AS attempts,
                (SELECT CAST(ROUND(AVG(x.score)) AS SIGNED) FROM attempt x JOIN quiz q ON q.quiz_id = x.quiz_id
                  JOIN `user` v ON v.user_id = x.user_id AND v.status = 'active'
                  WHERE q.module_id = m.module_id) AS average_score
         FROM module m
         LEFT JOIN (assignment a JOIN `user` u ON u.user_id = a.user_id AND u.status = 'active')
                ON a.module_id = m.module_id
         LEFT JOIN progress p ON p.user_id = a.user_id AND p.module_id = a.module_id
         GROUP BY m.module_id, m.title, m.topic
         ORDER BY m.title"
    )->fetchAll());
}

// ---- Shared pieces of the report pages ----

/** A headline number. $tone 'warning' colours the value (the note always says what it means). */
/**
 * One figure on a dashboard. $tone colours the card by what the figure means:
 * 'warning' (needs attention, the number itself turns amber), 'low' (amber icon) or
 * 'good' (green icon). The colour is never the only signal: the label and note say it too.
 */
function stat_card(string $label, string $value, string $note = '', string $tone = '', string $icon = ''): void
{
    $class = match ($tone) {
        'warning' => ' is-warning',
        'low'     => ' tone-warning',
        'good'    => ' tone-success',
        default   => '',
    };
    ?>
    <div class="card stat<?= $class ?>">
        <?php if ($icon !== ''): ?><span class="stat-icon"><?= icon($icon) ?></span><?php endif; ?>
        <p class="stat-label"><?= e($label) ?></p>
        <p class="stat-value"><?= e($value) ?></p>
        <?php if ($note !== ''): ?><p class="stat-note"><?= e($note) ?></p><?php endif; ?>
    </div>
    <?php
}

/** "64%", or a dash that screen readers read as "None". */
function percent_text(?int $value, string $none = 'None'): string
{
    return $value === null
        ? '<span class="muted" aria-hidden="true">–</span><span class="visually-hidden">' . e($none) . '</span>'
        : e($value) . '%';
}

/** A small progress bar with its percentage, for table cells. */
function completion_bar(?int $value, string $label): string
{
    if ($value === null) {
        return percent_text(null, 'Nothing assigned');
    }
    return '<span class="table-progress"><progress class="progress" max="100" value="' . e($value) . '" aria-label="'
        . e($label) . '"></progress><span>' . e($value) . '%</span></span>';
}

/**
 * Bar chart: average score per topic, lowest first. Plain HTML and SVG, with no JavaScript
 * and no style attributes (the CSP allows neither): each bar's length is an SVG width
 * attribute. The topic and its score are printed as text beside every bar, so the chart
 * also reads correctly with a screen reader, and the Reports page repeats it as a table.
 */
function score_chart(array $topics): void
{
    ?>
    <ul class="bar-chart">
        <?php foreach ($topics as $topic): $score = max(0, min(100, $topic['average_score'])); ?>
            <li class="bar-row<?= $topic['needs_training'] ? ' is-low' : '' ?>" data-topic="<?= e($topic['topic']) ?>" data-score="<?= e($score) ?>">
                <span class="bar-label">
                    <span><?= e(topic_label($topic['topic'])) ?></span>
                    <?php if ($topic['needs_training']): ?>
                        <span class="bar-flag"><?= icon('alert') ?>Below <?= e($topic['pass_mark']) ?>% pass mark</span>
                    <?php endif; ?>
                </span>
                <svg class="bar" aria-hidden="true" focusable="false">
                    <rect class="bar-track" width="100%" height="100%"/>
                    <?php if ($score > 0): ?>
                        <rect class="bar-fill" width="<?= e($score) ?>%" height="100%" rx="4"/>
                        <rect class="bar-fill" width="<?= e(min($score, 2)) ?>%" height="100%"/>
                    <?php endif; ?>
                </svg>
                <span class="bar-value"><?= e($score) ?>%</span>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php
}

/** Table of one employee's assigned modules (rows from employee_modules()). */
function module_progress_table(array $modules): void
{
    ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">Module</th>
                    <th scope="col">Status</th>
                    <th scope="col">Video</th>
                    <th scope="col" class="num">Best score</th>
                    <th scope="col" class="num">Attempts</th>
                    <th scope="col">Due or completed</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($modules as $module): [$status] = learning_status($module); ?>
                <tr>
                    <td class="strong"><?= e($module['title']) ?><span class="cell-note"><?= e(topic_label($module['topic'])) ?></span></td>
                    <td data-label="Status"><?= status_badge($status) ?></td>
                    <td data-label="Video"><?= $module['video_watched'] ? 'Watched' : '<span class="muted">Not watched</span>' ?></td>
                    <td class="num" data-label="Best score"><?= percent_text($module['best_score'], 'No attempts') ?></td>
                    <td class="num" data-label="Attempts"><?= e($module['attempts']) ?></td>
                    <td class="nowrap" data-label="Due or completed"><?php
                        if ($module['completed_date'] !== null) {
                            echo 'Completed ', e(format_date($module['completed_date']));
                        } elseif ($module['due_date'] !== null) {
                            echo 'Due ', e(format_date($module['due_date']));
                        } else {
                            echo '<span class="muted">No due date</span>';
                        } ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}

/**
 * Table of quiz attempts (rows from employee_attempts()). Only the employee gets links to
 * the answer pages; the SME Administrator sees the scores.
 */
function attempts_table(array $attempts, bool $linkResults): void
{
    ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">Date</th>
                    <th scope="col">Module</th>
                    <th scope="col" class="num">Score</th>
                    <th scope="col">Result</th>
                    <?php if ($linkResults): ?><th scope="col"><span class="visually-hidden">Answers</span></th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($attempts as $attempt): ?>
                <tr>
                    <td class="nowrap strong"><?= e(format_date_time($attempt['attempt_date'])) ?></td>
                    <td data-label="Module"><?= e($attempt['title']) ?></td>
                    <td class="num" data-label="Score"><?= e($attempt['score']) ?>%</td>
                    <td data-label="Result"><?= status_badge($attempt['status']) ?></td>
                    <?php if ($linkResults): ?>
                        <td class="actions"><a class="btn btn-small btn-secondary" href="<?= e(url('employee/result.php?id=' . $attempt['attempt_id'])) ?>"
                            aria-label="View answers: <?= e($attempt['title']) ?>, <?= e(format_date_time($attempt['attempt_date'])) ?>">View answers</a></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}
