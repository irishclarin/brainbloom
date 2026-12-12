<?php
/**
 * StudySpace — page header
 * Expects: $user, $settings, $activePage, $pageTitle (optional)
 */
if (!isset($user) || !isset($settings)) {
    die('Application context missing.');
}

sync_notifications($pdo, (int) $user['id'], $settings);

$notifStmt = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY is_read ASC, created_at DESC LIMIT 6');
$notifStmt->execute([(int) $user['id']]);
$notifications = $notifStmt->fetchAll();

$unreadStmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
$unreadStmt->execute([(int) $user['id']]);
$unreadCount = (int) $unreadStmt->fetchColumn();

$todayStmt = $pdo->prepare("SELECT COALESCE(SUM(duration_minutes), 0) FROM study_sessions
    WHERE user_id = ? AND status = 'completed' AND DATE(ended_at) = CURDATE()");
$todayStmt->execute([(int) $user['id']]);
$sidebarMinutesToday = (int) $todayStmt->fetchColumn();
$sidebarGoalMinutes = max(1, (float) $settings['daily_goal_hours'] * 60);
$sidebarGoalPercent = min(100, (int) round($sidebarMinutesToday / $sidebarGoalMinutes * 100));

$avatarUrl = avatar_url($user['avatar'] ?? null);
$currentPage = $activePage ?? 'home';
$title = $pageTitle ?? 'StudySpace';
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= e($settings['theme'] ?? 'light') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="theme-color" content="#faf8f3">
    <title><?= e($title) ?> · StudySpace</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
    <?php if (!empty($pageChart)): ?>
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <?php endif; ?>
    <script>
        // Apply the saved theme before paint to avoid a flash.
        (function () {
            try {
                var stored = localStorage.getItem('studyspace-theme');
                if (stored === 'dark' || stored === 'light') {
                    document.documentElement.setAttribute('data-theme', stored);
                }
            } catch (e) {}
        })();
    </script>
</head>
<body>
<div class="app-shell">
    <?php include __DIR__ . '/sidebar.php'; ?>

    <div class="app-main">
        <header class="topbar">
            <button class="icon-btn d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarNav" aria-controls="sidebarNav" aria-label="Open navigation">
                <i class="bi bi-list"></i>
            </button>

            <div class="topbar-heading d-none d-md-block">
                <span class="topbar-eyebrow"><?= e(date('l, F j')) ?></span>
                <span class="topbar-page"><?= e($title) ?></span>
            </div>

            <form class="topbar-search" action="<?= url('pages/search.php') ?>" method="get" role="search">
                <i class="bi bi-search"></i>
                <input type="search" name="q" placeholder="Search notes, tasks, events…" value="<?= e($_GET['q'] ?? '') ?>" aria-label="Search StudySpace">
                <kbd class="d-none d-xl-inline">↵</kbd>
            </form>

            <div class="topbar-actions">
                <button class="icon-btn" type="button" id="themeToggle" aria-label="Toggle light and dark mode" title="Toggle theme">
                    <i class="bi bi-moon-stars theme-icon-dark"></i>
                    <i class="bi bi-sun theme-icon-light"></i>
                </button>

                <div class="dropdown">
                    <button class="icon-btn notification-btn" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Notifications">
                        <i class="bi bi-bell"></i>
                        <?php if ($unreadCount > 0): ?>
                            <span class="notif-dot"><?= $unreadCount > 9 ? '9+' : $unreadCount ?></span>
                        <?php endif; ?>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end notification-menu">
                        <div class="notification-head">
                            <strong>Notifications</strong>
                            <?php if ($unreadCount > 0): ?>
                                <form action="<?= url('actions/notification-actions.php') ?>" method="post">
                                    <?= csrf_field() ?>
                                    <button type="submit" name="action" value="mark_all" class="link-btn">Mark all read</button>
                                </form>
                            <?php endif; ?>
                        </div>
                        <?php if ($notifications): ?>
                            <div class="notification-list">
                                <?php foreach ($notifications as $note): ?>
                                    <a class="notification-item <?= $note['is_read'] ? '' : 'is-unread' ?>" href="<?= url('actions/notification-actions.php?read=' . (int) $note['id'] . '&token=' . urlencode(csrf_token())) ?>">
                                        <span class="notif-icon notif-<?= e($note['type']) ?>">
                                            <i class="bi <?= $note['type'] === 'exam' ? 'bi-mortarboard' : ($note['type'] === 'task' ? 'bi-check2-square' : 'bi-clock') ?>"></i>
                                        </span>
                                        <span class="notif-copy">
                                            <span class="notif-title"><?= e($note['title']) ?></span>
                                            <span class="notif-message"><?= e($note['message']) ?></span>
                                            <span class="notif-time"><?= e(time_ago($note['created_at'])) ?></span>
                                        </span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="notification-empty">
                                <i class="bi bi-bell-slash"></i>
                                <p>You are all caught up.</p>
                            </div>
                        <?php endif; ?>
                        <a class="notification-footer" href="<?= url('pages/tasks.php') ?>">View tasks <i class="bi bi-arrow-right"></i></a>
                    </div>
                </div>

                <div class="dropdown">
                    <button class="profile-trigger" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account menu">
                        <?php if ($avatarUrl): ?>
                            <img src="<?= e($avatarUrl) ?>" alt="" class="avatar avatar-sm">
                        <?php else: ?>
                            <span class="avatar avatar-sm avatar-fallback"><?= e(initials($user['full_name'])) ?></span>
                        <?php endif; ?>
                        <span class="profile-trigger-name d-none d-xl-inline"><?= e(explode(' ', $user['full_name'])[0]) ?></span>
                        <i class="bi bi-chevron-down d-none d-xl-inline"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end profile-menu">
                        <li class="profile-menu-head">
                            <strong><?= e($user['full_name']) ?></strong>
                            <span><?= e($user['email']) ?></span>
                        </li>
                        <li><a class="dropdown-item" href="<?= url('pages/profile.php') ?>"><i class="bi bi-person"></i> My profile</a></li>
                        <li><a class="dropdown-item" href="<?= url('pages/settings.php') ?>"><i class="bi bi-sliders"></i> Settings</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="<?= url('auth/logout.php') ?>" method="post">
                                <?= csrf_field() ?>
                                <button class="dropdown-item text-danger" type="submit"><i class="bi bi-box-arrow-right"></i> Log out</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="page-content">
            <?php foreach (get_flashes() as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show app-alert" role="alert">
                    <i class="bi <?= $flash['type'] === 'success' ? 'bi-check-circle' : ($flash['type'] === 'danger' ? 'bi-exclamation-circle' : 'bi-info-circle') ?>"></i>
                    <span><?= e($flash['message']) ?></span>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endforeach; ?>
