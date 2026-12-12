<?php
require_once __DIR__ . '/../includes/app.php';
$user = require_login($pdo);
$userId = (int) $user['id'];
$wantsJson = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';

if (!is_post() || !verify_csrf()) {
    if ($wantsJson) json_response(['success' => false, 'message' => 'Session expired.'], 419);
    flash('danger', 'Your session expired. Please try again.');
    redirect('pages/settings.php');
}

$action = $_POST['action'] ?? '';

if ($action === 'toggle_theme') {
    $theme = ($_POST['theme'] ?? '') === 'dark' ? 'dark' : 'light';
    $stmt = $pdo->prepare('INSERT INTO user_settings (user_id, theme) VALUES (?, ?)
        ON DUPLICATE KEY UPDATE theme = VALUES(theme)');
    $stmt->execute([$userId, $theme]);
    if ($wantsJson) {
        json_response(['success' => true, 'theme' => $theme]);
    }
    redirect('pages/settings.php');
}

if ($action === 'update') {
    $goal = (float) ($_POST['daily_goal_hours'] ?? 2);
    $focus = (int) ($_POST['focus_minutes'] ?? 25);
    $short = (int) ($_POST['short_break'] ?? 5);
    $long = (int) ($_POST['long_break'] ?? 15);
    $theme = ($_POST['theme'] ?? '') === 'dark' ? 'dark' : 'light';

    if ($goal < 0.5 || $goal > 16) {
        flash('danger', 'Daily goal should be between 0.5 and 16 hours.');
        redirect('pages/settings.php');
    }
    if ($focus < 5 || $focus > 120 || $short < 1 || $short > 60 || $long < 5 || $long > 120) {
        flash('danger', 'Please choose reasonable timer lengths.');
        redirect('pages/settings.php');
    }

    $stmt = $pdo->prepare('INSERT INTO user_settings
        (user_id, daily_goal_hours, focus_minutes, short_break, long_break, theme, notify_exams, notify_tasks, notify_sessions)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            daily_goal_hours = VALUES(daily_goal_hours),
            focus_minutes = VALUES(focus_minutes),
            short_break = VALUES(short_break),
            long_break = VALUES(long_break),
            theme = VALUES(theme),
            notify_exams = VALUES(notify_exams),
            notify_tasks = VALUES(notify_tasks),
            notify_sessions = VALUES(notify_sessions)');
    $stmt->execute([
        $userId,
        round($goal, 1),
        $focus,
        $short,
        $long,
        $theme,
        !empty($_POST['notify_exams']) ? 1 : 0,
        !empty($_POST['notify_tasks']) ? 1 : 0,
        !empty($_POST['notify_sessions']) ? 1 : 0,
    ]);

    flash('success', 'Settings saved.');
    redirect('pages/settings.php');
}

flash('danger', 'Unknown settings action.');
redirect('pages/settings.php');
