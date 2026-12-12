<?php
require_once __DIR__ . '/../includes/app.php';
$user = require_login($pdo);
$settings = get_user_settings($pdo, (int) $user['id']);

$activePage = 'settings';
$pageTitle = 'Settings';

include __DIR__ . '/../includes/header.php';
?>

<section class="page-heading">
    <div>
        <span class="section-kicker"><i class="bi bi-sliders"></i> Make it yours</span>
        <h1>Settings</h1>
        <p>Tune the pace, reminders, and appearance of your StudySpace.</p>
    </div>
</section>

<form method="post" action="<?= url('actions/settings-actions.php') ?>" class="settings-form">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="update">

    <div class="settings-layout">
        <div class="settings-main">
            <section class="surface-card settings-card">
                <div class="settings-card-head">
                    <span class="settings-icon icon-lavender"><i class="bi bi-person-gear"></i></span>
                    <div>
                        <h2>Account settings</h2>
                        <p>The basics of your StudySpace account.</p>
                    </div>
                </div>
                <div class="settings-account-grid">
                    <div class="settings-account-item"><span>Full name</span><strong><?= e($user['full_name']) ?></strong></div>
                    <div class="settings-account-item"><span>Username</span><strong>@<?= e($user['username']) ?></strong></div>
                    <div class="settings-account-item"><span>Email</span><strong><?= e($user['email']) ?></strong></div>
                    <div class="settings-account-item"><span>Joined</span><strong><?= e(date('M j, Y', strtotime($user['created_at']))) ?></strong></div>
                </div>
                <a href="<?= url('pages/profile.php') ?>" class="btn btn-soft btn-sm"><i class="bi bi-pencil"></i> Edit account details</a>
            </section>

            <section class="surface-card settings-card">
                <div class="settings-card-head">
                    <span class="settings-icon icon-sage"><i class="bi bi-bullseye"></i></span>
                    <div>
                        <h2>Study preferences</h2>
                        <p>Your daily goal and the rhythm of your focus timer.</p>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="dailyGoal">Daily study goal</label>
                        <div class="input-group app-input-group">
                            <input type="number" class="form-control" id="dailyGoal" name="daily_goal_hours" min="0.5" max="16" step="0.5" value="<?= e(number_format((float) $settings['daily_goal_hours'], 1)) ?>" required>
                            <span class="input-group-text">hours</span>
                        </div>
                        <span class="form-hint">A realistic target beats an ambitious one you dread.</span>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Daily goal shortcuts</label>
                        <div class="goal-shortcuts">
                            <?php foreach ([1, 2, 3, 5] as $goal): ?>
                                <button type="button" class="filter-chip" data-goal-shortcut="<?= $goal ?>"><?= $goal ?>h</button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <div class="row g-3 mt-0">
                    <div class="col-md-4">
                        <label class="form-label" for="focusMinutes">Focus session</label>
                        <div class="input-group app-input-group">
                            <input type="number" class="form-control" id="focusMinutes" name="focus_minutes" min="5" max="120" value="<?= (int) $settings['focus_minutes'] ?>" required>
                            <span class="input-group-text">min</span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="shortBreak">Short break</label>
                        <div class="input-group app-input-group">
                            <input type="number" class="form-control" id="shortBreak" name="short_break" min="1" max="60" value="<?= (int) $settings['short_break'] ?>" required>
                            <span class="input-group-text">min</span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="longBreak">Long break</label>
                        <div class="input-group app-input-group">
                            <input type="number" class="form-control" id="longBreak" name="long_break" min="5" max="120" value="<?= (int) $settings['long_break'] ?>" required>
                            <span class="input-group-text">min</span>
                        </div>
                    </div>
                </div>
            </section>

            <section class="surface-card settings-card">
                <div class="settings-card-head">
                    <span class="settings-icon icon-blue"><i class="bi bi-bell"></i></span>
                    <div>
                        <h2>Notification preferences</h2>
                        <p>Gentle reminders, only when they are useful.</p>
                    </div>
                </div>
                <div class="notification-settings">
                    <label class="notification-toggle">
                        <span class="notification-toggle-copy">
                            <span class="notification-toggle-title"><i class="bi bi-mortarboard"></i> Exam reminders</span>
                            <span class="notification-toggle-sub">Alerts for exams and quizzes in the next 7 days.</span>
                        </span>
                        <span class="form-check form-switch app-switch">
                            <input class="form-check-input" type="checkbox" name="notify_exams" value="1" <?= $settings['notify_exams'] ? 'checked' : '' ?>>
                        </span>
                    </label>
                    <label class="notification-toggle">
                        <span class="notification-toggle-copy">
                            <span class="notification-toggle-title"><i class="bi bi-check2-square"></i> Task reminders</span>
                            <span class="notification-toggle-sub">Alerts for tasks due today, tomorrow, or overdue.</span>
                        </span>
                        <span class="form-check form-switch app-switch">
                            <input class="form-check-input" type="checkbox" name="notify_tasks" value="1" <?= $settings['notify_tasks'] ? 'checked' : '' ?>>
                        </span>
                    </label>
                    <label class="notification-toggle">
                        <span class="notification-toggle-copy">
                            <span class="notification-toggle-title"><i class="bi bi-clock-history"></i> Study session reminders</span>
                            <span class="notification-toggle-sub">Alerts for study sessions planned today or tomorrow.</span>
                        </span>
                        <span class="form-check form-switch app-switch">
                            <input class="form-check-input" type="checkbox" name="notify_sessions" value="1" <?= $settings['notify_sessions'] ? 'checked' : '' ?>>
                        </span>
                    </label>
                </div>
            </section>

            <section class="surface-card settings-card">
                <div class="settings-card-head">
                    <span class="settings-icon icon-peach"><i class="bi bi-palette"></i></span>
                    <div>
                        <h2>Appearance</h2>
                        <p>Choose the light that feels easiest on your eyes.</p>
                    </div>
                </div>
                <div class="theme-options">
                    <label class="theme-option <?= $settings['theme'] === 'light' ? 'active' : '' ?>">
                        <input type="radio" name="theme" value="light" <?= $settings['theme'] === 'light' ? 'checked' : '' ?>>
                        <span class="theme-swatch theme-swatch-light">
                            <span class="swatch-side"></span>
                            <span class="swatch-card"></span>
                            <span class="swatch-line"></span>
                        </span>
                        <span class="theme-label"><i class="bi bi-sun"></i> Light mode</span>
                    </label>
                    <label class="theme-option <?= $settings['theme'] === 'dark' ? 'active' : '' ?>">
                        <input type="radio" name="theme" value="dark" <?= $settings['theme'] === 'dark' ? 'checked' : '' ?>>
                        <span class="theme-swatch theme-swatch-dark">
                            <span class="swatch-side"></span>
                            <span class="swatch-card"></span>
                            <span class="swatch-line"></span>
                        </span>
                        <span class="theme-label"><i class="bi bi-moon-stars"></i> Dark mode</span>
                    </label>
                </div>
            </section>

            <div class="settings-save-bar">
                <span><i class="bi bi-cloud-check"></i> Changes are saved to your account.</span>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check2"></i> Save settings</button>
            </div>
        </div>

        <aside class="settings-aside">
            <div class="surface-card settings-aside-card">
                <span class="section-kicker">Quick tip</span>
                <h3>A calmer default</h3>
                <p>A 25/5 rhythm is a good starting point. If focus is hard, try 15/3. If you are in deep flow, try 50/10.</p>
                <div class="settings-timer-preview">
                    <span>Focus</span><strong><?= (int) $settings['focus_minutes'] ?> min</strong>
                    <span>Break</span><strong><?= (int) $settings['short_break'] ?> min</strong>
                </div>
                <a href="<?= url('pages/timer.php') ?>" class="btn btn-soft btn-sm w-100">Try it now <i class="bi bi-arrow-right"></i></a>
            </div>

            <div class="surface-card settings-aside-card">
                <span class="section-kicker">Privacy</span>
                <h3>Your data, yours</h3>
                <p>Notes, tasks, events, sessions, and analytics are tied only to your account. Other users cannot see them.</p>
                <div class="privacy-row"><i class="bi bi-shield-check"></i> Private by account</div>
                <div class="privacy-row"><i class="bi bi-key"></i> Password hashed securely</div>
            </div>
        </aside>
    </div>
</form>

<section class="surface-card settings-card mt-4">
    <div class="settings-card-head">
        <span class="settings-icon icon-pink"><i class="bi bi-shield-lock"></i></span>
        <div>
            <h2>Change password</h2>
            <p>Use a password you do not use anywhere else.</p>
        </div>
    </div>
    <form method="post" action="<?= url('actions/profile-actions.php') ?>" class="app-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="change_password">
        <input type="hidden" name="return_to" value="settings">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="settingsCurrent">Current password</label>
                <input type="password" class="form-control" id="settingsCurrent" name="current_password" autocomplete="current-password" required>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="settingsNew">New password</label>
                <input type="password" class="form-control" id="settingsNew" name="new_password" minlength="8" autocomplete="new-password" required>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="settingsConfirm">Confirm new password</label>
                <input type="password" class="form-control" id="settingsConfirm" name="confirm_password" autocomplete="new-password" required>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-soft"><i class="bi bi-shield-check"></i> Update password</button>
        </div>
    </form>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
