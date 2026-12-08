<?php
// Sends a training video to the browser: video.php?id=MODULE_ID
//
// SECURITY: this is the only way to get a video. The files are in storage/videos, which
// Apache refuses to serve. Every request, including each part of a video that is being
// played, checks the login and, for an employee, that the module is assigned to them.
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$user = require_role([ROLE_PLATFORM_ADMIN, ROLE_EMPLOYEE]);

$module = $user['role'] === ROLE_EMPLOYEE
    ? require_assigned_module($_GET['id'] ?? null)
    : require_module($_GET['id'] ?? null);

$path = video_file($module['video_path']);
if ($path === null) {
    show_error_page(404);
}

// Let go of the session, otherwise the user's other pages would wait for the video to finish.
session_write_close();
while (ob_get_level() > 0) {
    ob_end_clean();
}

$size  = filesize($path);
$start = 0;
$end   = $size - 1;

// Browsers ask for a video in parts ("Range: bytes=1000-"), which also makes seeking work.
if (preg_match('/^bytes=(\d{0,15})-(\d{0,15})$/', $_SERVER['HTTP_RANGE'] ?? '', $range) && $range[1] . $range[2] !== '') {
    if ($range[1] === '') { // "-500" means the last 500 bytes
        $start = max(0, $size - (int) $range[2]);
    } else {
        $start = (int) $range[1];
        $end = $range[2] === '' ? $end : min($end, (int) $range[2]);
    }
    if ($start > $end) {
        http_response_code(416);
        header("Content-Range: bytes */$size");
        exit;
    }
    http_response_code(206);
    header("Content-Range: bytes $start-$end/$size");
}

header('Content-Type: video/' . pathinfo($path, PATHINFO_EXTENSION));
header('Content-Length: ' . ($end - $start + 1));
header('Accept-Ranges: bytes');

set_time_limit(0);
$file = fopen($path, 'rb');
fseek($file, $start);
$left = $end - $start + 1;
while ($left > 0 && !feof($file)) {
    $chunk = fread($file, min(262144, $left));
    echo $chunk;
    flush();
    $left -= strlen($chunk);
}
