<?php
require_once __DIR__ . '/../includes/app.php';
$user = require_login($pdo);

if (!is_post() || !verify_csrf()) {
    flash('danger', 'Your session expired. Please try again.');
    redirect('pages/calendar.php');
}

$action = $_POST['action'] ?? '';
$userId = (int) $user['id'];
$categories = ['Examination', 'Quiz', 'Assignment', 'Project', 'Deadline', 'Study Session', 'Personal'];
$view = in_array($_POST['return_view'] ?? '', ['month', 'week', 'day'], true) ? $_POST['return_view'] : 'month';
$returnDate = valid_date($_POST['return_date'] ?? '') ? $_POST['return_date'] : date('Y-m-d');
$returnUrl = 'pages/calendar.php?view=' . $view . '&date=' . $returnDate;

if ($action === 'create' || $action === 'update') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $eventDate = $_POST['event_date'] ?? '';
    $startTime = trim($_POST['start_time'] ?? '');
    $endTime = trim($_POST['end_time'] ?? '');
    $category = in_array($_POST['category'] ?? '', $categories, true) ? $_POST['category'] : 'Personal';
    $color = $_POST['color'] ?? '#8B7EC8';

    if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
        $color = '#8B7EC8';
    }
    if ($title === '' || !valid_date($eventDate)) {
        flash('danger', 'An event needs a title and a valid date.');
        redirect($returnUrl);
    }
    if ($startTime !== '' && !valid_time($startTime)) {
        $startTime = '';
    }
    if ($endTime !== '' && !valid_time($endTime)) {
        $endTime = '';
    }
    if ($startTime !== '' && $endTime !== '' && strtotime($endTime) <= strtotime($startTime)) {
        flash('danger', 'The end time should be after the start time.');
        redirect($returnUrl);
    }

    $title = mb_substr($title, 0, 190);
    $description = $description === '' ? null : mb_substr($description, 0, 2000);
    $startValue = $startTime === '' ? null : $startTime . (strlen($startTime) === 5 ? ':00' : '');
    $endValue = $endTime === '' ? null : $endTime . (strlen($endTime) === 5 ? ':00' : '');

    if ($action === 'create') {
        $stmt = $pdo->prepare('INSERT INTO calendar_events (user_id, title, description, event_date, start_time, end_time, category, color)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$userId, $title, $description, $eventDate, $startValue, $endValue, $category, $color]);
        flash('success', 'Event added to your calendar.');
    } else {
        $eventId = (int) ($_POST['event_id'] ?? 0);
        $stmt = $pdo->prepare('UPDATE calendar_events SET title = ?, description = ?, event_date = ?, start_time = ?, end_time = ?, category = ?, color = ?
            WHERE id = ? AND user_id = ?');
        $stmt->execute([$title, $description, $eventDate, $startValue, $endValue, $category, $color, $eventId, $userId]);
        $updated = true;
        if ($stmt->rowCount() === 0) {
            // An unchanged row also reports zero affected rows; verify ownership.
            $check = $pdo->prepare('SELECT id FROM calendar_events WHERE id = ? AND user_id = ?');
            $check->execute([$eventId, $userId]);
            $updated = (bool) $check->fetchColumn();
        }
        flash($updated ? 'success' : 'danger', $updated ? 'Event updated.' : 'That event was not found.');
        $returnUrl = 'pages/calendar.php?view=day&date=' . $eventDate;
    }
    redirect($returnUrl);
}

if ($action === 'delete') {
    $eventId = (int) ($_POST['event_id'] ?? 0);
    $stmt = $pdo->prepare('DELETE FROM calendar_events WHERE id = ? AND user_id = ?');
    $stmt->execute([$eventId, $userId]);
    flash($stmt->rowCount() ? 'success' : 'danger', $stmt->rowCount() ? 'Event deleted.' : 'That event was not found.');
    redirect($returnUrl);
}

flash('danger', 'Unknown calendar action.');
redirect($returnUrl);
