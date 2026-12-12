<?php
require_once __DIR__ . '/../includes/app.php';
$user = require_login($pdo);
$userId = (int) $user['id'];

// Mark one notification as read, then continue to its destination.
if (isset($_GET['read'])) {
    $token = $_GET['token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        flash('danger', 'Your session expired. Please try again.');
        redirect('pages/home.php');
    }
    $notificationId = (int) $_GET['read'];
    $stmt = $pdo->prepare('SELECT * FROM notifications WHERE id = ? AND user_id = ?');
    $stmt->execute([$notificationId, $userId]);
    $notification = $stmt->fetch();
    if ($notification) {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?')
            ->execute([$notificationId, $userId]);
        $link = $notification['link'] ?: 'pages/home.php';
        if (preg_match('#^pages/[A-Za-z0-9_\-]+\.php#', $link)) {
            redirect($link);
        }
    }
    redirect('pages/home.php');
}

if (is_post() && verify_csrf()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'mark_all') {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0')->execute([$userId]);
        flash('success', 'All notifications marked as read.');
    }
    redirect('pages/home.php');
}

redirect('pages/home.php');
