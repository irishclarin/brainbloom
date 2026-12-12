<?php
require_once __DIR__ . '/../includes/app.php';
$user = require_login($pdo);
$settings = get_user_settings($pdo, (int) $user['id']);
$userId = (int) $user['id'];

$activePage = 'timer';
$pageTitle = 'Study Timer';

$methods = $pdo->query('SELECT id, name, slug, focus_minutes, break_minutes FROM study_methods ORDER BY sort_order')->fetchAll();

$selectedMethod = null;
if (!empty($_GET['method'])) {
    $stmt = $pdo->prepare('SELECT * FROM study_methods WHERE slug = ?');
    $stmt->execute([$_GET['method']]);
    $selectedMethod = $stmt->fetch() ?: null;
}

$timerMethodId = $selectedMethod ? (int) $selectedMethod['id'] : 0;
$timerMethodName = $selectedMethod ? $selectedMethod['name'] : 'Free study';
$timerFocus = $selectedMethod ? (int) $selectedMethod['focus_minutes'] : (int) $settings['focus_minutes'];
$timerShort = $selectedMethod ? (int) $selectedMethod['break_minutes'] : (int) $settings['short_break'];
$timerLong = (int) $settings['long_break'];
$timerMethods = $methods;
$timerShowSelect = true;

$statStmt = function (string $sql) use ($pdo, $userId) {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId]);
    return $stmt->fetch(PDO::FETCH_NUM);
};
$todayStats = $statStmt("SELECT COUNT(*), COALESCE(SUM(duration_minutes), 0) FROM study_sessions WHERE user_id = ? AND status = 'completed' AND DATE(ended_at) = CURDATE()");
$weekStats = $statStmt("SELECT COUNT(*), COALESCE(SUM(duration_minutes), 0) FROM study_sessions WHERE user_id = ? AND status = 'completed' AND YEARWEEK(ended_at, 1) = YEARWEEK(CURDATE(), 1)");
$totalStats = $statStmt("SELECT COUNT(*), COALESCE(SUM(duration_minutes), 0) FROM study_sessions WHERE user_id = ? AND status = 'completed'");
$streaks = study_streaks($pdo, $userId);

$recentStmt = $pdo->prepare('SELECT * FROM study_sessions WHERE user_id = ? ORDER BY ended_at DESC LIMIT 8');
$recentStmt->execute([$userId]);
$recentSessions = $recentStmt->fetchAll();

$goalMinutes = max(1, (float) $settings['daily_goal_hours'] * 60);
$goalPercent = min(100, (int) round((int) $todayStats[1] / $goalMinutes * 100));

$extraScripts = '<script src="' . url('assets/js/timer.js') . '"></script>';
include __DIR__ . '/../includes/header.php';
?>

<section class="page-heading">
    <div>
        <span class="section-kicker"><i class="bi bi-stopwatch"></i> Deep focus</span>
        <h1>Study timer</h1>
        <p>A calm Pomodoro-style timer that saves every completed focus session to your analytics.</p>
    </div>
    <div class="heading-actions">
        <a href="<?= url('pages/study-methods.php') ?>" class="btn btn-soft"><i class="bi bi-lightbulb"></i> Browse methods</a>
    </div>
</section>

<div class="timer-stats">
    <div class="timer-stat">
        <span><i class="bi bi-sun"></i> Today</span>
        <strong><?= e(format_minutes($todayStats[1])) ?></strong>
        <small><?= (int) $todayStats[0] ?> session<?= (int) $todayStats[0] === 1 ? '' : 's' ?></small>
    </div>
    <div class="timer-stat">
        <span><i class="bi bi-calendar-week"></i> This week</span>
        <strong><?= e(format_minutes($weekStats[1])) ?></strong>
        <small><?= (int) $weekStats[0] ?> sessions</small>
    </div>
    <div class="timer-stat">
        <span><i class="bi bi-collection-play"></i> All time</span>
        <strong><?= e(format_minutes($totalStats[1])) ?></strong>
        <small><?= (int) $totalStats[0] ?> sessions</small>
    </div>
    <div class="timer-stat">
        <span><i class="bi bi-fire"></i> Streak</span>
        <strong><?= (int) $streaks['current'] ?> days</strong>
        <small>Longest <?= (int) $streaks['longest'] ?> days</small>
    </div>
</div>

<div class="goal-strip">
    <div class="goal-strip-copy">
        <strong><i class="bi bi-bullseye"></i> Daily study goal</strong>
        <span><?= e(format_minutes($todayStats[1])) ?> of <?= e(number_format((float) $settings['daily_goal_hours'], 1)) ?> hours — <?= $goalPercent ?>%</span>
    </div>
    <div class="progress app-progress goal-strip-progress">
        <div class="progress-bar" style="width: <?= $goalPercent ?>%"></div>
    </div>
    <a href="<?= url('pages/settings.php') ?>" class="text-link">Adjust goal</a>
</div>

<?php include __DIR__ . '/../includes/timer-widget.php'; ?>

<div class="row g-4 mt-1">
    <div class="col-lg-7">
        <section class="surface-card h-100">
            <div class="card-heading">
                <div>
                    <span class="section-kicker">Recent activity</span>
                    <h2>Completed sessions</h2>
                </div>
                <a class="text-link" href="<?= url('pages/analytics.php') ?>">Analytics <i class="bi bi-arrow-right"></i></a>
            </div>
            <?php if ($recentSessions): ?>
                <div class="session-list">
                    <?php foreach ($recentSessions as $session): ?>
                        <div class="session-row">
                            <span class="session-icon"><i class="bi bi-check2"></i></span>
                            <div class="session-copy">
                                <strong><?= e($session['method_name']) ?></strong>
                                <span>
                                    <?= e(format_minutes($session['duration_minutes'])) ?> focus
                                    <?php if ($session['break_minutes']): ?> · <?= (int) $session['break_minutes'] ?>m break<?php endif; ?>
                                    <?php if ($session['notes']): ?> · <?= e($session['notes']) ?><?php endif; ?>
                                </span>
                            </div>
                            <div class="session-side">
                                <span><?= e(date('M j, g:i A', strtotime($session['ended_at']))) ?></span>
                                <form method="post" action="<?= url('actions/study-actions.php') ?>" data-confirm="Remove this study session?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="session_id" value="<?= (int) $session['id'] ?>">
                                    <button type="submit" class="icon-btn-sm" aria-label="Delete session"><i class="bi bi-trash3"></i></button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state compact">
                    <span class="empty-icon"><i class="bi bi-hourglass"></i></span>
                    <h3>No sessions yet</h3>
                    <p>Start the timer above. Your first completed session will appear here.</p>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <div class="col-lg-5">
        <section class="surface-card h-100">
            <div class="card-heading">
                <div>
                    <span class="section-kicker">Already studied?</span>
                    <h2>Log a session</h2>
                </div>
            </div>
            <p class="muted-copy">Studied away from your screen? Add the session manually so your analytics stay accurate.</p>
            <form method="post" action="<?= url('actions/study-actions.php') ?>" class="app-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="log_manual">
                <div class="form-group">
                    <label class="form-label" for="manualMethod">Study method</label>
                    <select class="form-select" name="method_id" id="manualMethod">
                        <option value="0">Free study</option>
                        <?php foreach ($methods as $method): ?>
                            <option value="<?= (int) $method['id'] ?>"><?= e($method['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-3">
                    <div class="col-6">
                        <label class="form-label" for="sessionDate">Date</label>
                        <input type="date" class="form-control" id="sessionDate" name="session_date" value="<?= e(date('Y-m-d')) ?>" max="<?= e(date('Y-m-d')) ?>" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="sessionStart">Start time</label>
                        <input type="time" class="form-control" id="sessionStart" name="start_time" value="<?= e(date('H:i')) ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="manualDuration">Duration (minutes)</label>
                    <input type="number" class="form-control" id="manualDuration" name="duration_minutes" min="1" max="600" placeholder="45" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="manualNotes">Note <span>(optional)</span></label>
                    <input type="text" class="form-control" id="manualNotes" name="notes" maxlength="255" placeholder="What did you work on?">
                </div>
                <button type="submit" class="btn btn-soft w-100"><i class="bi bi-plus-lg"></i> Add session</button>
            </form>
        </section>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
