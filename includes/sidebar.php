<?php
/** StudySpace — sidebar navigation. Expects $currentPage, $user, $settings. */
$navItems = [
    ['key' => 'home', 'label' => 'Home', 'icon' => 'bi-house-door', 'url' => 'pages/home.php'],
    ['key' => 'methods', 'label' => 'Study Methods', 'icon' => 'bi-lightbulb', 'url' => 'pages/study-methods.php'],
    ['key' => 'timer', 'label' => 'Study Timer', 'icon' => 'bi-stopwatch', 'url' => 'pages/timer.php'],
    ['key' => 'calendar', 'label' => 'Calendar', 'icon' => 'bi-calendar3', 'url' => 'pages/calendar.php'],
    ['key' => 'notes', 'label' => 'My Notes', 'icon' => 'bi-journal-text', 'url' => 'pages/notes.php'],
    ['key' => 'tasks', 'label' => 'My Tasks', 'icon' => 'bi-check2-square', 'url' => 'pages/tasks.php'],
    ['key' => 'analytics', 'label' => 'Analytics', 'icon' => 'bi-bar-chart-line', 'url' => 'pages/analytics.php'],
];
$accountItems = [
    ['key' => 'profile', 'label' => 'Profile', 'icon' => 'bi-person-circle', 'url' => 'pages/profile.php'],
    ['key' => 'settings', 'label' => 'Settings', 'icon' => 'bi-sliders', 'url' => 'pages/settings.php'],
];
$avatarUrl = avatar_url($user['avatar'] ?? null);
?>
<aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="sidebarNav" aria-labelledby="sidebarBrand">
    <div class="offcanvas-header sidebar-mobile-head">
        <span class="brand-name">StudySpace</span>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sidebarNav" aria-label="Close"></button>
    </div>

    <div class="offcanvas-body sidebar-inner">
        <a class="sidebar-brand" href="<?= url('pages/home.php') ?>">
            <span class="brand-mark"><i class="bi bi-mortarboard-fill"></i></span>
            <span class="brand-copy">
                <span class="brand-name">StudySpace</span>
                <span class="brand-tagline">Study smarter, calmly.</span>
            </span>
        </a>

        <div class="sidebar-scroll">
            <span class="nav-eyebrow">Workspace</span>
            <nav class="sidebar-nav" aria-label="Main navigation">
                <?php foreach ($navItems as $item): ?>
                    <a class="nav-link <?= $currentPage === $item['key'] ? 'active' : '' ?>" href="<?= url($item['url']) ?>">
                        <i class="bi <?= e($item['icon']) ?>"></i>
                        <span><?= e($item['label']) ?></span>
                        <?php if ($item['key'] === 'timer'): ?><span class="nav-chip">Focus</span><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <span class="nav-eyebrow">Account</span>
            <nav class="sidebar-nav" aria-label="Account navigation">
                <?php foreach ($accountItems as $item): ?>
                    <a class="nav-link <?= $currentPage === $item['key'] ? 'active' : '' ?>" href="<?= url($item['url']) ?>">
                        <i class="bi <?= e($item['icon']) ?>"></i>
                        <span><?= e($item['label']) ?></span>
                    </a>
                <?php endforeach; ?>
                <form action="<?= url('auth/logout.php') ?>" method="post" class="logout-form">
                    <?= csrf_field() ?>
                    <button class="nav-link nav-logout" type="submit">
                        <i class="bi bi-box-arrow-right"></i>
                        <span>Logout</span>
                    </button>
                </form>
            </nav>
        </div>

        <div class="sidebar-bottom">
            <div class="sidebar-goal-card">
                <div class="goal-top">
                    <span class="goal-label"><i class="bi bi-bullseye"></i> Daily goal</span>
                    <span class="goal-value"><?= e(format_minutes($sidebarMinutesToday)) ?> / <?= e(number_format((float) $settings['daily_goal_hours'], 1)) ?>h</span>
                </div>
                <div class="progress app-progress" role="progressbar" aria-valuenow="<?= $sidebarGoalPercent ?>" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar" style="width: <?= $sidebarGoalPercent ?>%"></div>
                </div>
                <a href="<?= url('pages/timer.php') ?>" class="goal-link">
                    <?= $sidebarGoalPercent >= 100 ? 'Goal completed — well done!' : 'Start a focus session' ?>
                    <i class="bi bi-arrow-right"></i>
                </a>
            </div>

            <a class="sidebar-user" href="<?= url('pages/profile.php') ?>">
                <?php if ($avatarUrl): ?>
                    <img src="<?= e($avatarUrl) ?>" alt="" class="avatar avatar-sm">
                <?php else: ?>
                    <span class="avatar avatar-sm avatar-fallback"><?= e(initials($user['full_name'])) ?></span>
                <?php endif; ?>
                <span class="sidebar-user-copy">
                    <strong><?= e($user['full_name']) ?></strong>
                    <span>@<?= e($user['username']) ?></span>
                </span>
                <i class="bi bi-three-dots"></i>
            </a>
        </div>
    </div>
</aside>
