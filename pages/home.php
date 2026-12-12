<?php
require_once __DIR__ . '/../includes/app.php';
$user = require_login($pdo);
$settings = get_user_settings($pdo, (int) $user['id']);
$userId = (int) $user['id'];

$activePage = 'home';
$pageTitle = 'Home';
$pageChart = true;

$quote = random_quote($pdo);

// Shared prepared queries.
$countStmt = function (string $sql, array $params) use ($pdo) {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt;
};

$tasksToday = (int) $countStmt(
    "SELECT COUNT(*) FROM tasks WHERE user_id = ? AND due_date = CURDATE() AND status <> 'Completed'",
    [$userId]
)->fetchColumn();

$completedToday = (int) $countStmt(
    "SELECT COUNT(*) FROM tasks WHERE user_id = ? AND status = 'Completed' AND DATE(completed_at) = CURDATE()",
    [$userId]
)->fetchColumn();

$minutesToday = (int) $countStmt(
    "SELECT COALESCE(SUM(duration_minutes), 0) FROM study_sessions WHERE user_id = ? AND status = 'completed' AND DATE(ended_at) = CURDATE()",
    [$userId]
)->fetchColumn();

$upcomingExamCount = (int) $countStmt(
    "SELECT COUNT(*) FROM calendar_events WHERE user_id = ? AND category IN ('Examination', 'Quiz')
     AND event_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)",
    [$userId]
)->fetchColumn();

$upcomingStmt = $pdo->prepare("SELECT * FROM calendar_events
    WHERE user_id = ? AND event_date >= CURDATE()
    ORDER BY event_date ASC, start_time ASC LIMIT 6");
$upcomingStmt->execute([$userId]);
$upcoming = $upcomingStmt->fetchAll();

$examStmt = $pdo->prepare("SELECT * FROM calendar_events
    WHERE user_id = ? AND category IN ('Examination', 'Quiz') AND event_date >= CURDATE()
    ORDER BY event_date ASC, start_time ASC LIMIT 1");
$examStmt->execute([$userId]);
$nextExam = $examStmt->fetch();

// Last seven days of study activity.
$weeklyStmt = $pdo->prepare("SELECT DATE(ended_at) AS d, SUM(duration_minutes) AS mins,
        COUNT(*) AS sessions
    FROM study_sessions
    WHERE user_id = ? AND status = 'completed' AND ended_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(ended_at)");
$weeklyStmt->execute([$userId]);
$weeklyMap = [];
foreach ($weeklyStmt->fetchAll() as $row) {
    $weeklyMap[$row['d']] = $row;
}
$chartLabels = [];
$chartMinutes = [];
$chartSessions = [];
$weekMinutes = 0;
for ($i = 6; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-{$i} days"));
    $chartLabels[] = date('D', strtotime($day));
    $mins = isset($weeklyMap[$day]) ? (int) $weeklyMap[$day]['mins'] : 0;
    $chartMinutes[] = $mins;
    $chartSessions[] = isset($weeklyMap[$day]) ? (int) $weeklyMap[$day]['sessions'] : 0;
    $weekMinutes += $mins;
}

$goalMinutes = max(1, (float) $settings['daily_goal_hours'] * 60);
$goalPercent = min(100, (int) round($minutesToday / $goalMinutes * 100));
$streaks = study_streaks($pdo, $userId);
$latestNoteStmt = $pdo->prepare('SELECT id, title, updated_at FROM notes WHERE user_id = ? ORDER BY updated_at DESC LIMIT 1');
$latestNoteStmt->execute([$userId]);
$latestNote = $latestNoteStmt->fetch();

$todayLine = $tasksToday > 0
    ? "You have {$tasksToday} task" . ($tasksToday === 1 ? '' : 's') . " due today. A focused hour can change the shape of your day."
    : "Nothing is due today. Use the breathing room to review, rest, or get ahead.";

$categoryIcons = [
    'Examination' => 'bi-mortarboard',
    'Quiz' => 'bi-patch-question',
    'Assignment' => 'bi-journal-check',
    'Project' => 'bi-kanban',
    'Deadline' => 'bi-alarm',
    'Study Session' => 'bi-book-half',
    'Personal' => 'bi-cup-hot',
];

include __DIR__ . '/../includes/header.php';
?>

<section class="dashboard-hero">
    <div class="dashboard-hero-copy">
        <span class="hero-kicker"><i class="bi bi-sunrise"></i> <?= e(date('l, F j')) ?></span>
        <h1><?= e(time_greeting()) ?>, <?= e(explode(' ', $user['full_name'])[0]) ?>.</h1>
        <p><?= e($todayLine) ?></p>
        <div class="hero-actions">
            <a href="<?= url('pages/timer.php') ?>" class="btn btn-primary"><i class="bi bi-play-fill"></i> Start a focus session</a>
            <a href="#upcoming-activities" class="btn btn-soft">See what's ahead <i class="bi bi-arrow-down"></i></a>
        </div>
    </div>
    <div class="dashboard-hero-side">
        <div class="hero-goal">
            <div class="hero-goal-ring" style="--progress: <?= $goalPercent ?>">
                <span><?= $goalPercent ?>%</span>
            </div>
            <div>
                <span class="hero-goal-label">Today's study goal</span>
                <strong><?= e(format_minutes($minutesToday)) ?> <span>of <?= e(number_format((float) $settings['daily_goal_hours'], 1)) ?>h</span></strong>
                <span class="hero-goal-note"><?= $goalPercent >= 100 ? 'Goal reached. Beautiful work.' : 'Keep going, one session at a time.' ?></span>
            </div>
        </div>
        <div class="hero-streak">
            <i class="bi bi-fire"></i>
            <div>
                <strong><?= (int) $streaks['current'] ?> day<?= $streaks['current'] === 1 ? '' : 's' ?></strong>
                <span>current study streak</span>
            </div>
        </div>
    </div>
    <div class="hero-orb hero-orb-1"></div>
    <div class="hero-orb hero-orb-2"></div>
</section>

<section class="overview-grid" aria-label="Today's overview">
    <article class="overview-card">
        <span class="overview-icon icon-lavender"><i class="bi bi-check2-square"></i></span>
        <div class="overview-copy">
            <span class="overview-label">Tasks due today</span>
            <strong><?= $tasksToday ?></strong>
            <span class="overview-meta"><?= $completedToday ?> completed today</span>
        </div>
        <a href="<?= url('pages/tasks.php?filter=today') ?>" class="overview-link" aria-label="View today's tasks"><i class="bi bi-arrow-up-right"></i></a>
    </article>
    <article class="overview-card">
        <span class="overview-icon icon-blue"><i class="bi bi-mortarboard"></i></span>
        <div class="overview-copy">
            <span class="overview-label">Upcoming exams</span>
            <strong><?= $upcomingExamCount ?></strong>
            <span class="overview-meta"><?= $nextExam ? 'Next: ' . e(friendly_date($nextExam['event_date'])) : 'Nothing scheduled' ?></span>
        </div>
        <a href="<?= url('pages/calendar.php') ?>" class="overview-link" aria-label="View calendar"><i class="bi bi-arrow-up-right"></i></a>
    </article>
    <article class="overview-card">
        <span class="overview-icon icon-sage"><i class="bi bi-clock-history"></i></span>
        <div class="overview-copy">
            <span class="overview-label">Study time today</span>
            <strong><?= e(format_minutes($minutesToday)) ?></strong>
            <span class="overview-meta"><?= e(format_minutes($weekMinutes)) ?> this week</span>
        </div>
        <a href="<?= url('pages/analytics.php') ?>" class="overview-link" aria-label="View analytics"><i class="bi bi-arrow-up-right"></i></a>
    </article>
    <article class="overview-card">
        <span class="overview-icon icon-peach"><i class="bi bi-fire"></i></span>
        <div class="overview-copy">
            <span class="overview-label">Study streak</span>
            <strong><?= (int) $streaks['current'] ?> days</strong>
            <span class="overview-meta">Longest: <?= (int) $streaks['longest'] ?> days</span>
        </div>
        <a href="<?= url('pages/analytics.php') ?>" class="overview-link" aria-label="View study consistency"><i class="bi bi-arrow-up-right"></i></a>
    </article>
</section>

<div class="row g-4 mt-1">
    <div class="col-lg-8">
        <section class="surface-card h-100">
            <div class="card-heading">
                <div>
                    <span class="section-kicker">Study progress</span>
                    <h2>Your last seven days</h2>
                </div>
                <div class="heading-side">
                    <span class="soft-pill"><i class="bi bi-clock"></i> <?= e(format_minutes($weekMinutes)) ?> focused</span>
                    <a class="text-link" href="<?= url('pages/analytics.php') ?>">Full analytics <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>
            <?php if ($weekMinutes > 0): ?>
                <div class="chart-wrap chart-wrap-sm">
                    <canvas id="weeklyStudyChart" aria-label="Weekly study minutes chart"></canvas>
                </div>
            <?php else: ?>
                <div class="empty-state compact">
                    <span class="empty-icon"><i class="bi bi-bar-chart"></i></span>
                    <h3>Your first session starts the story</h3>
                    <p>Complete a focus session and your weekly activity will appear here.</p>
                    <a href="<?= url('pages/timer.php') ?>" class="btn btn-soft btn-sm">Start studying</a>
                </div>
            <?php endif; ?>
            <div class="chart-summary">
                <div><span>Focus time</span><strong><?= e(format_minutes($weekMinutes)) ?></strong></div>
                <div><span>Sessions</span><strong><?= array_sum($chartSessions) ?></strong></div>
                <div><span>Daily average</span><strong><?= e(format_minutes($weekMinutes / 7)) ?></strong></div>
            </div>
        </section>
    </div>

    <div class="col-lg-4">
        <section class="quote-card" id="quoteCard">
            <div class="quote-top">
                <span class="quote-mark"><i class="bi bi-quote"></i></span>
                <span class="quote-audience" id="quoteAudience"><?= e($quote['audience']) ?></span>
            </div>
            <blockquote id="quoteText"><?= e($quote['quote']) ?></blockquote>
            <div class="quote-bottom">
                <span id="quoteAuthor">— <?= e($quote['author']) ?></span>
                <button type="button" class="quote-refresh" id="quoteRefresh" data-url="<?= url('actions/quote.php') ?>" aria-label="Show another quote">
                    <i class="bi bi-arrow-repeat"></i> New quote
                </button>
            </div>
        </section>

        <section class="surface-card mt-4">
            <div class="card-heading compact-heading">
                <div>
                    <span class="section-kicker">Quick actions</span>
                    <h2>What next?</h2>
                </div>
            </div>
            <div class="quick-actions">
                <a href="<?= url('pages/notes.php?new=1') ?>" class="quick-action">
                    <span class="quick-icon quick-lavender"><i class="bi bi-journal-plus"></i></span>
                    <span>Add note</span>
                </a>
                <a href="<?= url('pages/tasks.php?new=1') ?>" class="quick-action">
                    <span class="quick-icon quick-blue"><i class="bi bi-plus-square"></i></span>
                    <span>Add task</span>
                </a>
                <a href="<?= url('pages/timer.php') ?>" class="quick-action">
                    <span class="quick-icon quick-sage"><i class="bi bi-stopwatch"></i></span>
                    <span>Study timer</span>
                </a>
                <a href="<?= url('pages/calendar.php?new=1') ?>" class="quick-action">
                    <span class="quick-icon quick-peach"><i class="bi bi-calendar-plus"></i></span>
                    <span>Add event</span>
                </a>
            </div>
        </section>
    </div>
</div>

<div class="row g-4 mt-1">
    <div class="col-lg-7" id="upcoming-activities">
        <section class="surface-card h-100">
            <div class="card-heading">
                <div>
                    <span class="section-kicker">What's ahead</span>
                    <h2>Upcoming activities</h2>
                </div>
                <a class="text-link" href="<?= url('pages/calendar.php') ?>">Open calendar <i class="bi bi-arrow-right"></i></a>
            </div>
            <?php if ($upcoming): ?>
                <div class="activity-list">
                    <?php foreach ($upcoming as $event): ?>
                        <?php $days = days_until($event['event_date']); ?>
                        <a class="activity-row" href="<?= url('pages/calendar.php?view=day&date=' . urlencode($event['event_date'])) ?>">
                            <span class="activity-date <?= $event['category'] === 'Examination' ? 'is-exam' : '' ?>">
                                <strong><?= e(date('d', strtotime($event['event_date']))) ?></strong>
                                <span><?= e(strtoupper(date('M', strtotime($event['event_date'])))) ?></span>
                            </span>
                            <span class="activity-copy">
                                <span class="activity-title">
                                    <?= e($event['title']) ?>
                                    <?php if ($event['category'] === 'Examination'): ?><span class="mini-tag tag-exam">Exam</span><?php endif; ?>
                                    <?php if ($event['category'] === 'Quiz'): ?><span class="mini-tag tag-quiz">Quiz</span><?php endif; ?>
                                </span>
                                <span class="activity-meta">
                                    <i class="bi <?= e($categoryIcons[$event['category']] ?? 'bi-calendar-event') ?>"></i>
                                    <?= e($event['category']) ?>
                                    <?php if ($event['start_time']): ?> · <?= e(date('g:i A', strtotime($event['start_time']))) ?><?php endif; ?>
                                </span>
                            </span>
                            <span class="activity-when <?= $days !== null && $days <= 1 ? 'is-soon' : '' ?>"><?= e(countdown_label($event['event_date'])) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state compact">
                    <span class="empty-icon"><i class="bi bi-calendar-heart"></i></span>
                    <h3>A clear calendar</h3>
                    <p>Add an exam, deadline, or study block so future you knows what is coming.</p>
                    <a href="<?= url('pages/calendar.php?new=1') ?>" class="btn btn-soft btn-sm">Add an event</a>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <div class="col-lg-5">
        <section class="surface-card next-exam-card h-100">
            <div class="card-heading">
                <div>
                    <span class="section-kicker">Exam countdown</span>
                    <h2>Next on the horizon</h2>
                </div>
                <span class="overview-icon icon-lavender"><i class="bi bi-hourglass-split"></i></span>
            </div>
            <?php if ($nextExam): ?>
                <div class="exam-countdown" data-countdown data-countdown-date="<?= e($nextExam['event_date']) ?>" data-countdown-time="<?= e($nextExam['start_time'] ?: '08:00:00') ?>">
                    <div class="countdown-segment"><strong data-countdown-days>0</strong><span>days</span></div>
                    <span class="countdown-colon">:</span>
                    <div class="countdown-segment"><strong data-countdown-hours>00</strong><span>hours</span></div>
                    <span class="countdown-colon">:</span>
                    <div class="countdown-segment"><strong data-countdown-minutes>00</strong><span>min</span></div>
                </div>
                <div class="next-exam-info">
                    <strong><?= e($nextExam['title']) ?></strong>
                    <span><i class="bi bi-calendar3"></i> <?= e(date('l, M j', strtotime($nextExam['event_date']))) ?><?php if ($nextExam['start_time']): ?> at <?= e(date('g:i A', strtotime($nextExam['start_time']))) ?><?php endif; ?></span>
                    <?php if ($nextExam['description']): ?><p><?= e($nextExam['description']) ?></p><?php endif; ?>
                </div>
            <?php else: ?>
                <div class="empty-state compact">
                    <span class="empty-icon"><i class="bi bi-sun"></i></span>
                    <h3>No exams scheduled</h3>
                    <p>When you add an exam to the calendar, its countdown appears here.</p>
                    <a href="<?= url('pages/calendar.php?new=1') ?>" class="btn btn-soft btn-sm">Add exam</a>
                </div>
            <?php endif; ?>
            <?php if ($latestNote): ?>
                <a class="latest-note" href="<?= url('pages/notes.php?edit=' . (int) $latestNote['id']) ?>">
                    <span class="latest-note-icon"><i class="bi bi-journal-text"></i></span>
                    <span>
                        <span class="latest-note-label">Continue where you left off</span>
                        <strong><?= e($latestNote['title']) ?></strong>
                        <span class="latest-note-time">Updated <?= e(time_ago($latestNote['updated_at'])) ?></span>
                    </span>
                    <i class="bi bi-arrow-right"></i>
                </a>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php if ($weekMinutes > 0): ?>
<script>
(function () {
    var ctx = document.getElementById('weeklyStudyChart');
    if (!ctx || typeof Chart === 'undefined') return;
    var dark = document.documentElement.getAttribute('data-theme') === 'dark';
    var grid = dark ? 'rgba(255,255,255,.07)' : 'rgba(65,58,80,.07)';
    var label = dark ? '#c7c4d4' : '#8b8898';
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [{
                label: 'Study minutes',
                data: <?= json_encode($chartMinutes) ?>,
                backgroundColor: <?= json_encode(array_map(function ($m) {
                    return $m > 0 ? 'rgba(139,126,200,.72)' : 'rgba(139,126,200,.18)';
                }, $chartMinutes)) ?>,
                hoverBackgroundColor: '#6f60b7',
                borderRadius: 9,
                borderSkipped: false,
                barThickness: 26,
                maxBarThickness: 34
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: dark ? '#2f3040' : '#2f2f3a',
                    padding: 11,
                    cornerRadius: 10,
                    displayColors: false,
                    callbacks: {
                        label: function (context) {
                            var v = context.raw || 0;
                            return v >= 60 ? Math.floor(v / 60) + 'h ' + (v % 60) + 'm' : v + 'm';
                        }
                    }
                }
            },
            scales: {
                x: { grid: { display: false }, border: { display: false }, ticks: { color: label, font: { family: 'Plus Jakarta Sans', size: 12 } } },
                y: {
                    beginAtZero: true,
                    suggestedMax: 60,
                    grid: { color: grid, drawTicks: false },
                    border: { display: false },
                    ticks: {
                        color: label,
                        padding: 8,
                        stepSize: 15,
                        callback: function (v) { return v >= 60 ? Math.floor(v / 60) + 'h' : v + 'm'; }
                    }
                }
            }
        }
    });
})();
</script>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
