<?php
// Shared code for training modules, videos and quizzes.
declare(strict_types=1);

const TOPICS = [
    'phishing'           => 'Phishing',
    'ransomware'         => 'Ransomware',
    'password_security'  => 'Password security',
    'social_engineering' => 'Social engineering',
    'email_security'     => 'Email security',
];

const OPTION_LETTERS  = ['A', 'B', 'C', 'D'];
const MAX_VIDEO_BYTES = 100 * 1024 * 1024; // also set in platform/.htaccess
const VIDEO_TYPES     = ['video/mp4' => 'mp4', 'video/webm' => 'webm'];

function topic_label(string $topic): string
{
    return TOPICS[$topic] ?? $topic;
}

function format_duration(?int $seconds): string
{
    return $seconds === null ? 'Unknown' : sprintf('%d:%02d', intdiv($seconds, 60), $seconds % 60);
}

// ---- Uploading videos ----

/** Check an uploaded video. Returns an error message, or null when it is fine. */
function validate_video(mixed $file): ?string
{
    if (!is_array($file) || !is_int($file['error'] ?? null) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return 'Choose a video file.';
    }
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > MAX_VIDEO_BYTES) {
        return 'The video must be 100 MB or smaller.';
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return 'The upload failed. Please try again.';
    }
    // SECURITY (malicious upload): finfo reads the file's real content. The file name
    // and the type sent by the browser are ignored, because both can be faked, for
    // example shell.php renamed to lesson.mp4.
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    return isset(VIDEO_TYPES[$mime]) ? null : 'Only MP4 and WebM videos are allowed.';
}

/**
 * Move a validated upload into storage/videos. Returns [file name, seconds or null].
 *
 * SECURITY: the stored name is random, with an extension we choose, so an uploaded name
 * can neither be guessed nor contain "../" or ".php". The folder is also closed to the
 * browser (storage/.htaccess); videos are only sent by video.php.
 */
function store_video(array $file): array
{
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $name = bin2hex(random_bytes(16)) . '.' . VIDEO_TYPES[$mime];
    $path = APP_ROOT . '/storage/videos/' . $name;
    if (!move_uploaded_file($file['tmp_name'], $path)) {
        throw new RuntimeException('Could not save the uploaded video');
    }
    return [$name, video_duration($path)];
}

/** Full path of a stored video, or null if the name is not one of ours or the file is gone. */
function video_file(string $name): ?string
{
    $path = APP_ROOT . '/storage/videos/' . $name;
    return preg_match('/^[0-9a-f]{32}\.(mp4|webm)$/D', $name) && is_file($path) ? $path : null;
}

/** Length of a video in whole seconds, read from the file itself. Null if it cannot be found. */
function video_duration(string $path): ?int
{
    $seconds = str_ends_with($path, '.mp4') ? mp4_seconds($path) : webm_seconds($path);
    return $seconds !== null && $seconds >= 1 && $seconds < 86400 ? (int) round($seconds) : null;
}

/** An MP4 file is a list of boxes. The length is in the "mvhd" box inside the "moov" box. */
function mp4_seconds(string $path): ?float
{
    $handle = fopen($path, 'rb');
    $find = function (string $type, int $pos, int $end) use ($handle): ?array {
        while ($pos + 8 <= $end) {
            fseek($handle, $pos);
            $header = (string) fread($handle, 16);
            if (strlen($header) < 16) {
                return null;
            }
            $size = unpack('N', $header)[1];
            $headerSize = 8;
            if ($size === 1) { // large box: the size is in the next 8 bytes
                $size = unpack('J', $header, 8)[1];
                $headerSize = 16;
            } elseif ($size === 0) { // last box: runs to the end of the file
                $size = $end - $pos;
            }
            if ($size < $headerSize || $size > $end - $pos) {
                return null;
            }
            if (substr($header, 4, 4) === $type) {
                return [$pos + $headerSize, $pos + $size];
            }
            $pos += $size;
        }
        return null;
    };

    $moov = $find('moov', 0, filesize($path));
    $mvhd = $moov ? $find('mvhd', ...$moov) : null;
    if (!$mvhd) {
        return null;
    }
    fseek($handle, $mvhd[0]);
    $data = (string) fread($handle, 32);
    if (strlen($data) < 32) {
        return null;
    }
    $info = ord($data[0]) === 1
        ? unpack('Nscale/Jduration', $data, 20)
        : unpack('Nscale/Nduration', $data, 12);
    return $info['scale'] > 0 ? $info['duration'] / $info['scale'] : null;
}

/** In a WebM file the length is the "Duration" value near the start of the file. */
function webm_seconds(string $path): ?float
{
    $start = file_get_contents($path, false, null, 0, 256 * 1024);
    if (!preg_match('/\x44\x89(?:\x84(.{4})|\x88(.{8}))/s', $start, $match)) {
        return null;
    }
    $units = isset($match[2]) ? unpack('E', $match[2])[1] : unpack('G', $match[1])[1];
    $scale = preg_match('/\x2A\xD7\xB1\x83(.{3})/s', $start, $m) ? unpack('N', "\0" . $m[1])[1] : 1000000;
    $seconds = $units * $scale / 1e9;
    return is_finite($seconds) ? $seconds : null;
}

// ---- Modules and quizzes ----
//
// Each module has one quiz with a BANK of questions. quiz.question_count is how many of
// them one attempt draws at random, so retakes get a different set.

const MAX_QUESTIONS_PER_ATTEMPT = 50;

/** A module with its quiz, for the Platform Administrator. Shows a 404 page if it does not exist. */
function require_module(mixed $id): array
{
    $moduleId = positive_int($id);
    $module = $moduleId ? query(
        'SELECT m.*, q.quiz_id, q.pass_mark, q.question_count,
                (SELECT COUNT(*) FROM question x WHERE x.quiz_id = q.quiz_id) AS bank_size
         FROM module m JOIN quiz q ON q.module_id = m.module_id WHERE m.module_id = ?',
        [$moduleId]
    )->fetch() : false;
    return $module ?: show_error_page(404);
}

/** A quiz can be taken once its bank holds at least as many questions as one attempt draws. */
function quiz_is_ready(array $module): bool
{
    return $module['question_count'] > 0 && $module['bank_size'] >= $module['question_count'];
}

/** Once someone has taken a quiz its pass mark is locked, so saved results keep their meaning. */
function quiz_is_locked(int $quizId): bool
{
    return (bool) query('SELECT 1 FROM attempt WHERE quiz_id = ? LIMIT 1', [$quizId])->fetch();
}

/** A question that appears in someone's results cannot be edited or deleted. */
function question_is_used(int $questionId): bool
{
    return (bool) query('SELECT 1 FROM attempt_answer WHERE question_id = ? LIMIT 1', [$questionId])->fetch();
}

/** The answer choices of a question: ['A' => 'text', 'B' => 'text', ...]. C and D may be missing. */
function question_options(array $question): array
{
    $options = [];
    foreach (OPTION_LETTERS as $letter) {
        $text = $question['option_' . strtolower($letter)];
        if ($text !== null) {
            $options[$letter] = $text;
        }
    }
    return $options;
}

// ---- The employee's own modules ----

/**
 * SECURITY: an employee may only open a module that is assigned to them. The user id and
 * tenant id come from the session; only the module id comes from the URL. Anything else
 * gets a 403 and a line in the audit log.
 */
function require_assigned_module(mixed $id): array
{
    $moduleId = positive_int($id);
    $module = $moduleId ? query(
        'SELECT m.module_id, m.title, m.topic, m.description, m.video_path, m.duration, a.due_date,
                q.quiz_id, q.title AS quiz_title, q.pass_mark, q.question_count,
                (SELECT COUNT(*) FROM question x WHERE x.quiz_id = q.quiz_id) AS bank_size,
                p.progress_id IS NOT NULL    AS started,
                COALESCE(p.video_watched, 0) AS video_watched,
                COALESCE(p.quiz_passed, 0)   AS quiz_passed
         FROM assignment a
         JOIN module m ON m.module_id = a.module_id
         JOIN quiz q ON q.module_id = m.module_id
         LEFT JOIN progress p ON p.user_id = a.user_id AND p.module_id = a.module_id
         WHERE a.module_id = ? AND a.user_id = ? AND a.tenant_id = ?',
        [$moduleId, current_user()['user_id'], current_tenant_id()]
    )->fetch() : false;

    if (!$module) {
        deny_access('Tried to open module id ' . ($moduleId ?? 'invalid') . ', which is not assigned to them');
    }
    return $module;
}

/**
 * Status and percentage of an assigned module. Passing the quiz completes the module
 * (100%). Watching the whole video counts for 50% until then.
 */
function learning_status(array $module): array
{
    if ($module['quiz_passed']) {
        return ['completed', 100];
    }
    $percent = $module['video_watched'] ? 50 : 0;
    if ($module['due_date'] !== null && $module['due_date'] < date('Y-m-d')) {
        return ['overdue', $percent];
    }
    return [$module['started'] ? 'in progress' : 'not started', $percent];
}

/**
 * The questions of this employee's current attempt, as
 * [question_id => [shown letter => real letter, ...], ...] in the order they are shown.
 *
 * The draw is made once and kept in the session until the quiz is submitted, so reloading
 * the page cannot be used to fish for easier questions. Answer choices are shuffled too
 * (True/False keeps its order), so "question 3 is B" cannot be passed around.
 * Randomizer uses a cryptographically secure random generator by default.
 */
function quiz_draw(array $module, array $bank): array
{
    $quizId = $module['quiz_id'];
    $draw = $_SESSION['quiz_draw'][$quizId] ?? null;
    $stillValid = is_array($draw)
        && count($draw) === $module['question_count']
        && !array_diff_key($draw, $bank); // every drawn question still exists
    if ($stillValid) {
        return $draw;
    }

    $random = new Random\Randomizer();
    $draw = [];
    foreach ($random->shuffleArray($random->pickArrayKeys($bank, $module['question_count'])) as $questionId) {
        $letters = array_keys(question_options($bank[$questionId]));
        if (count($letters) > 2) {
            $letters = $random->shuffleArray($letters);
        }
        $draw[$questionId] = array_combine(array_slice(OPTION_LETTERS, 0, count($letters)), $letters);
    }
    return $_SESSION['quiz_draw'][$quizId] = $draw;
}

/**
 * Mark a quiz and save the attempt. $answers is [question_id => real letter] for exactly
 * the drawn questions. Returns the attempt id, or null if the quiz was already passed.
 *
 * SECURITY: the browser sends only the chosen letters. The correct answers are read here,
 * on the server, and the score is calculated here, so it cannot be changed by the user.
 */
function mark_quiz(array $module, array $answers): ?int
{
    $userId = current_user()['user_id'];
    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Lock this employee's progress row, so a double click cannot pass the quiz twice.
        query(
            'INSERT INTO progress (user_id, module_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE progress_id = progress_id',
            [$userId, $module['module_id']]
        );
        $passedBefore = query(
            'SELECT quiz_passed FROM progress WHERE user_id = ? AND module_id = ? FOR UPDATE',
            [$userId, $module['module_id']]
        )->fetchColumn();
        if ($passedBefore) {
            $pdo->rollBack();
            return null;
        }

        $correctOptions = query(
            'SELECT question_id, correct_option FROM question WHERE quiz_id = ?',
            [$module['quiz_id']]
        )->fetchAll(PDO::FETCH_KEY_PAIR);

        $correct = 0;
        foreach ($answers as $questionId => $letter) {
            $correct += $letter === $correctOptions[$questionId] ? 1 : 0;
        }
        $score  = intdiv($correct * 100, count($answers));
        $passed = $score >= $module['pass_mark'];

        query(
            'INSERT INTO attempt (quiz_id, user_id, score, status, attempt_date) VALUES (?, ?, ?, ?, NOW())',
            [$module['quiz_id'], $userId, $score, $passed ? 'passed' : 'failed']
        );
        $attemptId = (int) $pdo->lastInsertId();

        foreach ($answers as $questionId => $letter) {
            query(
                'INSERT INTO attempt_answer (attempt_id, question_id, selected_option, is_correct) VALUES (?, ?, ?, ?)',
                [$attemptId, $questionId, $letter, (int) ($letter === $correctOptions[$questionId])]
            );
        }
        if ($passed) {
            query(
                'UPDATE progress SET quiz_passed = 1, completed_date = NOW() WHERE user_id = ? AND module_id = ?',
                [$userId, $module['module_id']]
            );
        }
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $ex;
    }
    unset($_SESSION['quiz_draw'][$module['quiz_id']]); // the next attempt gets a new draw
    return $attemptId;
}
