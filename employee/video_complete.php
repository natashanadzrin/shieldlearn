<?php
// Called by assets/js/player.js when the video has played to the end.
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
$user = require_role([ROLE_EMPLOYEE]);
if (!is_post()) {
    redirect('employee/dashboard.php');
}

$module = require_assigned_module($_POST['module_id'] ?? null);
$moduleId = $module['module_id'];
$back = 'employee/module.php?id=' . $moduleId;

if (!$module['video_watched']) {
    // SECURITY: do not simply trust the browser's message that the video has ended. At least
    // 90% of the video's length must have passed since the employee opened it, so sending
    // this form straight away (for example with the developer tools) does not work.
    $started = $_SESSION['video_started'][$moduleId] ?? null;
    if ($started === null || time() - $started < 0.9 * ($module['duration'] ?? 0)) {
        flash('error', 'Please watch the whole video to unlock the quiz.');
        redirect($back);
    }
    query(
        'INSERT INTO progress (user_id, module_id, video_watched) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE video_watched = 1',
        [$user['user_id'], $moduleId]
    );
    unset($_SESSION['video_started'][$moduleId]);
    flash('success', 'Video completed. You can now take the quiz.');
}
redirect($back);
