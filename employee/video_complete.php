<?php
// Called by assets/js/player.js when the employee has played the video to the end without
// skipping ahead. Watching is optional (the quiz is always open); this only records it,
// so the reports can show who actually watched.
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
$user = require_role([ROLE_EMPLOYEE]);
if (!is_post()) {
    redirect('employee/dashboard.php');
}

$module = require_assigned_module($_POST['module_id'] ?? null);
$moduleId = $module['module_id'];
$watched = (bool) $module['video_watched'];

if (!$watched) {
    // SECURITY: do not simply trust the browser's message that the video was watched. At
    // least half the video's length (enough for 2x speed) must have passed since the
    // employee opened it, so sending this request straight away is not recorded.
    $started = $_SESSION['video_started'][$moduleId] ?? null;
    $watched = $started !== null && time() - $started >= 0.5 * ($module['duration'] ?? 0);
    if ($watched) {
        query(
            'INSERT INTO progress (user_id, module_id, video_watched) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE video_watched = 1',
            [$user['user_id'], $moduleId]
        );
        unset($_SESSION['video_started'][$moduleId]);
    }
}

header('Content-Type: application/json');
echo json_encode(['watched' => $watched]);
