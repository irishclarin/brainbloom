<?php
require_once __DIR__ . '/../includes/app.php';
$user = require_login($pdo);
$userId = (int) $user['id'];
$wantsJson = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';

if (!is_post()) {
    if ($wantsJson) json_response(['success' => false, 'message' => 'POST required.'], 405);
    redirect('pages/timer.php');
}

if (!verify_csrf()) {
    if ($wantsJson) json_response(['success' => false, 'message' => 'Session expired. Refresh and try again.'], 419);
    flash('danger', 'Your session expired. Please try again.');
    redirect('pages/timer.php');
}

$action = $_POST['action'] ?? '';

/** Resolve a method from the database, returning id + name. */
function resolve_method(PDO $pdo, int $methodId): array
{
    if ($methodId > 0) {
        $stmt = $pdo->prepare('SELECT id, name FROM study_methods WHERE id = ?');
        $stmt->execute([$methodId]);
        $method = $stmt->fetch();
        if ($method) {
            return ['id' => (int) $method['id'], 'name' => $method['name']];
        }
    }
    return ['id' => null, 'name' => 'Free study'];
}

if ($action === 'save_session') {
    $method = resolve_method($pdo, (int) ($_POST['method_id'] ?? 0));
    $duration = (int) ($_POST['duration_minutes'] ?? 0);
    $breakMinutes = max(0, min(120, (int) ($_POST['break_minutes'] ?? 0)));
    $notes = trim($_POST['notes'] ?? '');
    $status = ($_POST['status'] ?? 'completed') === 'partial' ? 'partial' : 'completed';

    if ($duration < 1) {
        json_response(['success' => false, 'message' => 'Study for at least a minute before saving.'], 422);
    }
    $duration = min(600, $duration);

    $startedRaw = trim($_POST['started_at'] ?? '');
    $endedRaw = trim($_POST['ended_at'] ?? '');
    $started = $startedRaw !== '' ? strtotime($startedRaw) : time() - $duration * 60;
    $ended = $endedRaw !== '' ? strtotime($endedRaw) : time();
    if ($started === false) $started = time() - $duration * 60;
    if ($ended === false || $ended <= $started) $ended = $started + $duration * 60;

    $stmt = $pdo->prepare('INSERT INTO study_sessions
        (user_id, method_id, method_name, duration_minutes, break_minutes, started_at, ended_at, notes, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([
        $userId, $method['id'], $method['name'], $duration, $breakMinutes,
        date('Y-m-d H:i:s', $started), date('Y-m-d H:i:s', $ended),
        $notes === '' ? null : mb_substr($notes, 0, 255), $status,
    ]);
    $sessionId = (int) $pdo->lastInsertId();

    $todayStmt = $pdo->prepare("SELECT COALESCE(SUM(duration_minutes), 0) FROM study_sessions
        WHERE user_id = ? AND status = 'completed' AND DATE(ended_at) = CURDATE()");
    $todayStmt->execute([$userId]);

    json_response([
        'success' => true,
        'message' => 'Study session saved — ' . format_minutes($duration) . ' of focus.',
        'session_id' => $sessionId,
        'today_minutes' => (int) $todayStmt->fetchColumn(),
        'method_name' => $method['name'],
    ]);
}

if ($action === 'log_manual') {
    $method = resolve_method($pdo, (int) ($_POST['method_id'] ?? 0));
    $duration = (int) ($_POST['duration_minutes'] ?? 0);
    $date = valid_date($_POST['session_date'] ?? '') ? $_POST['session_date'] : date('Y-m-d');
    $start = trim($_POST['start_time'] ?? '');
    if (!valid_time($start)) $start = date('H:i');
    $notes = trim($_POST['notes'] ?? '');

    if ($duration < 1 || $duration > 600) {
        flash('danger', 'Enter a study duration between 1 and 600 minutes.');
        redirect('pages/timer.php');
    }
    $startTs = strtotime($date . ' ' . $start . ':00');
    $endTs = $startTs + $duration * 60;

    $stmt = $pdo->prepare('INSERT INTO study_sessions
        (user_id, method_id, method_name, duration_minutes, break_minutes, started_at, ended_at, notes, status)
        VALUES (?, ?, ?, ?, 0, ?, ?, ?, ?)');
    $stmt->execute([
        $userId, $method['id'], $method['name'], $duration,
        date('Y-m-d H:i:s', $startTs), date('Y-m-d H:i:s', $endTs),
        $notes === '' ? null : mb_substr($notes, 0, 255), 'completed',
    ]);
    flash('success', 'Session logged: ' . format_minutes($duration) . ' of ' . $method['name'] . '.');
    redirect('pages/timer.php');
}

if ($action === 'delete') {
    $sessionId = (int) ($_POST['session_id'] ?? 0);
    $stmt = $pdo->prepare('DELETE FROM study_sessions WHERE id = ? AND user_id = ?');
    $stmt->execute([$sessionId, $userId]);
    flash($stmt->rowCount() ? 'success' : 'danger', $stmt->rowCount() ? 'Session removed.' : 'That session was not found.');
    redirect('pages/timer.php');
}

flash('danger', 'Unknown study action.');
redirect('pages/timer.php');
