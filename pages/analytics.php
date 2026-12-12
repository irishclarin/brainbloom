<?php
require_once __DIR__ . '/../includes/app.php';
$user = require_login($pdo);
$settings = get_user_settings($pdo, (int) $user['id']);
$userId = (int) $user['id'];

$activePage = 'analytics';
$pageTitle = 'Analytics';
$pageChart = true;

$one = function (string $sql) use ($pdo, $userId) {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId]);
    return $stmt;
};

$totalMinutes = (int) $one("SELECT COALESCE(SUM(duration_minutes), 0) FROM study_sessions WHERE user_id = ? AND status = 'completed'")->fetchColumn();
$weekMinutes = (int) $one("SELECT COALESCE(SUM(duration_minutes), 0) FROM study_sessions WHERE user_id = ? AND status = 'completed' AND YEARWEEK(ended_at, 1) = YEARWEEK(CURDATE(), 1)")->fetchColumn();
$monthMinutes = (int) $one("SELECT COALESCE(SUM(duration_minutes), 0) FROM study_sessions WHERE user_id = ? AND status = 'completed' AND YEAR(ended_at) = YEAR(CURDATE()) AND MONTH(ended_at) = MONTH(CURDATE())")->fetchColumn();
$totalSessions = (int) $one("SELECT COUNT(*) FROM study_sessions WHERE user_id = ? AND status = 'completed'")->fetchColumn();
$todayMinutes = (int) $one("SELECT COALESCE(SUM(duration_minutes), 0) FROM study_sessions WHERE user_id = ? AND status = 'completed' AND DATE(ended_at) = CURDATE()")->fetchColumn();
$activeDays30 = (int) $one("SELECT COUNT(DISTINCT DATE(ended_at)) FROM study_sessions WHERE user_id = ? AND status = 'completed' AND ended_at >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)")->fetchColumn();
$consistency = (int) round($activeDays30 / 30 * 100);
$averageDaily = (int) round($monthMinutes / max(1, (int) date('j')));
$streaks = study_streaks($pdo, $userId);

$taskStats = $one("SELECT COUNT(*) AS total, SUM(status = 'Completed') AS done FROM tasks WHERE user_id = ?")->fetch();
$totalTasks = (int) ($taskStats['total'] ?? 0);
$doneTasks = (int) ($taskStats['done'] ?? 0);
$openTasks = $totalTasks - $doneTasks;
$taskPercent = $totalTasks > 0 ? (int) round($doneTasks / $totalTasks * 100) : 0;

$methodStmt = $pdo->prepare("SELECT COALESCE(method_name, 'Free study') AS method, COUNT(*) AS sessions, COALESCE(SUM(duration_minutes), 0) AS minutes
    FROM study_sessions WHERE user_id = ? AND status = 'completed'
    GROUP BY method_name ORDER BY minutes DESC, sessions DESC");
$methodStmt->execute([$userId]);
$methodRows = $methodStmt->fetchAll();
$topMethod = $methodRows[0] ?? null;

$strongDayStmt = $pdo->prepare("SELECT DATE_FORMAT(ended_at, '%W') AS day_name, SUM(duration_minutes) AS mins
    FROM study_sessions WHERE user_id = ? AND status = 'completed' AND ended_at >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)
    GROUP BY DATE_FORMAT(ended_at, '%W') ORDER BY mins DESC LIMIT 1");
$strongDayStmt->execute([$userId]);
$strongDay = $strongDayStmt->fetch();

// Weekly chart (last 7 days).
$weekStmt = $pdo->prepare("SELECT DATE(ended_at) d, SUM(duration_minutes) mins, COUNT(*) sessions
    FROM study_sessions WHERE user_id = ? AND status = 'completed' AND ended_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(ended_at)");
$weekStmt->execute([$userId]);
$weekMap = [];
foreach ($weekStmt->fetchAll() as $row) $weekMap[$row['d']] = $row;
$weekLabels = [];
$weekData = [];
$weekSessionData = [];
for ($i = 6; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-{$i} days"));
    $weekLabels[] = date('D', strtotime($day));
    $weekData[] = isset($weekMap[$day]) ? (int) $weekMap[$day]['mins'] : 0;
    $weekSessionData[] = isset($weekMap[$day]) ? (int) $weekMap[$day]['sessions'] : 0;
}

// Monthly chart (last 6 months).
$monthStmt = $pdo->prepare("SELECT DATE_FORMAT(ended_at, '%Y-%m') ym, SUM(duration_minutes) mins, COUNT(*) sessions
    FROM study_sessions WHERE user_id = ? AND status = 'completed' AND ended_at >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 5 MONTH)
    GROUP BY DATE_FORMAT(ended_at, '%Y-%m')");
$monthStmt->execute([$userId]);
$monthMap = [];
foreach ($monthStmt->fetchAll() as $row) $monthMap[$row['ym']] = $row;
$monthLabels = [];
$monthData = [];
$monthSessions = [];
for ($i = 5; $i >= 0; $i--) {
    $ym = date('Y-m', strtotime('-' . $i . ' months'));
    $monthLabels[] = date('M', strtotime($ym . '-01'));
    $monthData[] = isset($monthMap[$ym]) ? round((int) $monthMap[$ym]['mins'] / 60, 1) : 0;
    $monthSessions[] = isset($monthMap[$ym]) ? (int) $monthMap[$ym]['sessions'] : 0;
}

// Method distribution: top five + Other.
$distributionRows = array_slice($methodRows, 0, 5);
$distLabels = [];
$distData = [];
$distSessions = [];
$otherMinutes = 0;
$otherSessions = 0;
foreach ($methodRows as $index => $row) {
    if ($index < 5) {
        $distLabels[] = $row['method'];
        $distData[] = (int) $row['minutes'];
        $distSessions[] = (int) $row['sessions'];
    } else {
        $otherMinutes += (int) $row['minutes'];
        $otherSessions += (int) $row['sessions'];
    }
}
if ($otherMinutes > 0) {
    $distLabels[] = 'Other methods';
    $distData[] = $otherMinutes;
    $distSessions[] = $otherSessions;
}

// Heatmap: 12 aligned weeks (Sunday start).
$todayTs = strtotime(date('Y-m-d'));
$currentSunday = strtotime('-' . (int) date('w') . ' days', $todayTs);
$heatStart = strtotime('-11 weeks', $currentSunday);
$heatEnd = strtotime('+6 days', $currentSunday);
$heatStmt = $pdo->prepare("SELECT DATE(ended_at) d, SUM(duration_minutes) mins
    FROM study_sessions WHERE user_id = ? AND status = 'completed' AND DATE(ended_at) BETWEEN ? AND ?
    GROUP BY DATE(ended_at)");
$heatStmt->execute([$userId, date('Y-m-d', $heatStart), date('Y-m-d', $heatEnd)]);
$heatMap = [];
foreach ($heatStmt->fetchAll() as $row) $heatMap[$row['d']] = (int) $row['mins'];

$heatCells = [];
for ($ts = $heatStart; $ts <= $heatEnd; $ts = strtotime('+1 day', $ts)) {
    $date = date('Y-m-d', $ts);
    $mins = $heatMap[$date] ?? 0;
    if ($mins <= 0) {
        $level = 0;
    } elseif ($mins <= 30) {
        $level = 1;
    } elseif ($mins <= 60) {
        $level = 2;
    } elseif ($mins <= 120) {
        $level = 3;
    } else {
        $level = 4;
    }
    $heatCells[] = [
        'date' => $date,
        'mins' => $mins,
        'level' => $level,
        'future' => $date > date('Y-m-d'),
        'today' => $date === date('Y-m-d'),
    ];
}

$methodColors = ['#8B7EC8', '#7EA2C9', '#7FA88F', '#E8B08A', '#D49AA8', '#C9A24D', '#D97B6C'];
$goalMinutes = max(1, (float) $settings['daily_goal_hours'] * 60);
$todayGoalPercent = min(100, (int) round($todayMinutes / $goalMinutes * 100));

include __DIR__ . '/../includes/header.php';
?>

<section class="page-heading">
    <div>
        <span class="section-kicker"><i class="bi bi-bar-chart-line"></i> Real progress, not guesswork</span>
        <h1>Your study analytics</h1>
        <p>Every number here comes from sessions, tasks, and activity you have actually recorded.</p>
    </div>
    <div class="heading-actions">
        <span class="data-live-pill"><span class="pulse-dot"></span> Live from your workspace</span>
    </div>
</section>

<section class="analytics-stats">
    <article class="analytics-stat featured">
        <span class="analytics-icon"><i class="bi bi-hourglass-split"></i></span>
        <div>
            <span class="analytics-label">Total study hours</span>
            <strong><?= e(minutes_to_hours($totalMinutes)) ?><small>h</small></strong>
            <span class="analytics-meta"><?= $totalSessions ?> completed session<?= $totalSessions === 1 ? '' : 's' ?></span>
        </div>
    </article>
    <article class="analytics-stat">
        <span class="analytics-icon icon-blue"><i class="bi bi-calendar-week"></i></span>
        <div>
            <span class="analytics-label">This week</span>
            <strong><?= e(minutes_to_hours($weekMinutes)) ?><small>h</small></strong>
            <span class="analytics-meta"><?= e(format_minutes($weekMinutes)) ?> focused</span>
        </div>
    </article>
    <article class="analytics-stat">
        <span class="analytics-icon icon-sage"><i class="bi bi-calendar-month"></i></span>
        <div>
            <span class="analytics-label">This month</span>
            <strong><?= e(minutes_to_hours($monthMinutes)) ?><small>h</small></strong>
            <span class="analytics-meta"><?= e(format_minutes($monthMinutes)) ?> focused</span>
        </div>
    </article>
    <article class="analytics-stat">
        <span class="analytics-icon icon-peach"><i class="bi bi-collection-play"></i></span>
        <div>
            <span class="analytics-label">Study sessions</span>
            <strong><?= $totalSessions ?></strong>
            <span class="analytics-meta">Across all methods</span>
        </div>
    </article>
    <article class="analytics-stat">
        <span class="analytics-icon icon-pink"><i class="bi bi-clock-history"></i></span>
        <div>
            <span class="analytics-label">Average daily</span>
            <strong><?= e(format_minutes($averageDaily)) ?></strong>
            <span class="analytics-meta">This month, per day</span>
        </div>
    </article>
    <article class="analytics-stat">
        <span class="analytics-icon icon-gold"><i class="bi bi-check2-circle"></i></span>
        <div>
            <span class="analytics-label">Tasks completed</span>
            <strong><?= $doneTasks ?><small>/<?= $totalTasks ?></small></strong>
            <span class="analytics-meta"><?= $taskPercent ?>% of all tasks</span>
        </div>
    </article>
    <article class="analytics-stat">
        <span class="analytics-icon icon-lavender"><i class="bi bi-activity"></i></span>
        <div>
            <span class="analytics-label">Consistency</span>
            <strong><?= $consistency ?><small>%</small></strong>
            <span class="analytics-meta">Active <?= $activeDays30 ?> of last 30 days</span>
        </div>
    </article>
    <article class="analytics-stat">
        <span class="analytics-icon icon-fire"><i class="bi bi-fire"></i></span>
        <div>
            <span class="analytics-label">Study streak</span>
            <strong><?= (int) $streaks['current'] ?><small> days</small></strong>
            <span class="analytics-meta">Longest: <?= (int) $streaks['longest'] ?> days</span>
        </div>
    </article>
</section>

<div class="insight-strip">
    <div class="insight-item">
        <span class="insight-icon"><i class="bi bi-lightbulb"></i></span>
        <div>
            <span>Most used method</span>
            <strong><?= e($topMethod['method'] ?? 'None yet') ?></strong>
        </div>
    </div>
    <div class="insight-item">
        <span class="insight-icon"><i class="bi bi-star"></i></span>
        <div>
            <span>Strongest study day</span>
            <strong><?= e($strongDay['day_name'] ?? 'No data yet') ?></strong>
        </div>
    </div>
    <div class="insight-item">
        <span class="insight-icon"><i class="bi bi-bullseye"></i></span>
        <div>
            <span>Today vs daily goal</span>
            <strong><?= e(format_minutes($todayMinutes)) ?> / <?= e(number_format((float) $settings['daily_goal_hours'], 1)) ?>h</strong>
        </div>
    </div>
    <div class="insight-goal">
        <div class="progress app-progress"><div class="progress-bar" style="width:<?= $todayGoalPercent ?>%"></div></div>
        <span><?= $todayGoalPercent ?>% of today's goal</span>
    </div>
</div>

<?php if ($totalSessions > 0 || $totalTasks > 0): ?>
<div class="row g-4">
    <div class="col-lg-7">
        <section class="surface-card chart-card h-100">
            <div class="card-heading">
                <div>
                    <span class="section-kicker">Weekly rhythm</span>
                    <h2>Study time this week</h2>
                </div>
                <span class="soft-pill"><?= e(format_minutes(array_sum($weekData))) ?> total</span>
            </div>
            <div class="chart-wrap">
                <canvas id="analyticsWeeklyChart"></canvas>
            </div>
        </section>
    </div>
    <div class="col-lg-5">
        <section class="surface-card chart-card h-100">
            <div class="card-heading">
                <div>
                    <span class="section-kicker">Where your time goes</span>
                    <h2>Study method distribution</h2>
                </div>
            </div>
            <?php if ($distData): ?>
                <div class="donut-wrap">
                    <canvas id="analyticsMethodChart"></canvas>
                    <div class="donut-center"><strong><?= $totalSessions ?></strong><span>sessions</span></div>
                </div>
                <div class="chart-legend">
                    <?php foreach ($distLabels as $i => $label): ?>
                        <span><i style="background:<?= e($methodColors[$i % count($methodColors)]) ?>"></i><?= e($label) ?> <em><?= e(format_minutes($distData[$i])) ?></em></span>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state compact"><span class="empty-icon"><i class="bi bi-pie-chart"></i></span><h3>No method data</h3><p>Complete a study session to see the distribution.</p></div>
            <?php endif; ?>
        </section>
    </div>

    <div class="col-lg-7">
        <section class="surface-card chart-card h-100">
            <div class="card-heading">
                <div>
                    <span class="section-kicker">Six-month view</span>
                    <h2>Monthly study activity</h2>
                </div>
                <span class="soft-pill">Hours studied</span>
            </div>
            <div class="chart-wrap">
                <canvas id="analyticsMonthlyChart"></canvas>
            </div>
        </section>
    </div>
    <div class="col-lg-5">
        <section class="surface-card chart-card h-100">
            <div class="card-heading">
                <div>
                    <span class="section-kicker">Follow-through</span>
                    <h2>Task completion</h2>
                </div>
                <span class="soft-pill"><?= $taskPercent ?>%</span>
            </div>
            <?php if ($totalTasks > 0): ?>
                <div class="donut-wrap donut-wrap-small">
                    <canvas id="analyticsTaskChart"></canvas>
                    <div class="donut-center"><strong><?= $taskPercent ?>%</strong><span>complete</span></div>
                </div>
                <div class="task-donut-stats">
                    <span><i class="status-dot done"></i> <?= $doneTasks ?> completed</span>
                    <span><i class="status-dot open"></i> <?= $openTasks ?> open</span>
                </div>
            <?php else: ?>
                <div class="empty-state compact"><span class="empty-icon"><i class="bi bi-check2-square"></i></span><h3>No tasks yet</h3><p>Add tasks to track your follow-through.</p><a href="<?= url('pages/tasks.php?new=1') ?>" class="btn btn-soft btn-sm">Add a task</a></div>
            <?php endif; ?>
        </section>
    </div>
</div>

<section class="surface-card heatmap-card mt-4">
    <div class="card-heading">
        <div>
            <span class="section-kicker">Consistency over intensity</span>
            <h2>Study activity heatmap</h2>
            <p class="card-subcopy">A darker square means more focus minutes. Twelve weeks, one honest picture.</p>
        </div>
        <div class="heatmap-legend">
            <span>Less</span>
            <i class="heat-cell heat-0"></i><i class="heat-cell heat-1"></i><i class="heat-cell heat-2"></i><i class="heat-cell heat-3"></i><i class="heat-cell heat-4"></i>
            <span>More</span>
        </div>
    </div>
    <div class="heatmap-wrap">
        <div class="heatmap-weekdays">
            <span>Sun</span><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span>
        </div>
        <div class="heatmap-grid" role="img" aria-label="Study activity heatmap for the last twelve weeks">
            <?php foreach ($heatCells as $cell): ?>
                <span class="heat-cell heat-<?= $cell['future'] ? 'future' : $cell['level'] ?> <?= $cell['today'] ? 'is-today' : '' ?>"
                      title="<?= e(date('M j, Y', strtotime($cell['date']))) ?> — <?= $cell['future'] ? 'upcoming' : e(format_minutes($cell['mins'])) . ' studied' ?>"></span>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="heatmap-footer">
        <span><i class="bi bi-calendar3"></i> <?= e(date('M j', $heatStart)) ?> – <?= e(date('M j, Y', $heatEnd)) ?></span>
        <span><strong><?= $activeDays30 ?></strong> active days in the last 30</span>
    </div>
</section>
<?php else: ?>
    <section class="surface-card">
        <div class="empty-state analytics-empty">
            <span class="empty-icon"><i class="bi bi-graph-up-arrow"></i></span>
            <h3>Your analytics start with one session</h3>
            <p>Study with the timer or log a session, then return here to see real charts and trends from your own work.</p>
            <div class="empty-actions">
                <a href="<?= url('pages/timer.php') ?>" class="btn btn-primary"><i class="bi bi-play-fill"></i> Start studying</a>
                <a href="<?= url('pages/tasks.php?new=1') ?>" class="btn btn-soft">Add a task</a>
            </div>
        </div>
    </section>
<?php endif; ?>

<script>
(function () {
    if (typeof Chart === 'undefined') return;
    var dark = document.documentElement.getAttribute('data-theme') === 'dark';
    var textColor = dark ? '#c7c4d4' : '#7c788a';
    var gridColor = dark ? 'rgba(255,255,255,.07)' : 'rgba(65,58,80,.07)';
    Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
    Chart.defaults.color = textColor;

    var tooltip = {
        backgroundColor: dark ? '#2f3040' : '#2f2f3a',
        padding: 11,
        cornerRadius: 10,
        displayColors: false
    };
    function minsLabel(v) {
        v = Math.round(v || 0);
        return v >= 60 ? Math.floor(v / 60) + 'h ' + (v % 60) + 'm' : v + 'm';
    }

    var weekly = document.getElementById('analyticsWeeklyChart');
    if (weekly) {
        new Chart(weekly, {
            type: 'bar',
            data: {
                labels: <?= json_encode($weekLabels) ?>,
                datasets: [{
                    label: 'Minutes',
                    data: <?= json_encode($weekData) ?>,
                    backgroundColor: 'rgba(139,126,200,.75)',
                    hoverBackgroundColor: '#6f60b7',
                    borderRadius: 8,
                    borderSkipped: false,
                    maxBarThickness: 40
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: Object.assign({}, tooltip, { callbacks: { label: function (c) { return minsLabel(c.raw); } } }) },
                scales: {
                    x: { grid: { display: false }, border: { display: false } },
                    y: { beginAtZero: true, grid: { color: gridColor, drawTicks: false }, border: { display: false }, ticks: { callback: function (v) { return v >= 60 ? Math.floor(v / 60) + 'h' : v + 'm'; }, padding: 8 } }
                }
            }
        });
    }

    var monthly = document.getElementById('analyticsMonthlyChart');
    if (monthly) {
        var mctx = monthly.getContext('2d');
        var grad = mctx.createLinearGradient(0, 0, 0, 260);
        grad.addColorStop(0, 'rgba(127,168,143,.34)');
        grad.addColorStop(1, 'rgba(127,168,143,0)');
        new Chart(monthly, {
            type: 'line',
            data: {
                labels: <?= json_encode($monthLabels) ?>,
                datasets: [{
                    label: 'Hours',
                    data: <?= json_encode($monthData) ?>,
                    borderColor: '#6f9b82',
                    backgroundColor: grad,
                    fill: true,
                    tension: .38,
                    pointBackgroundColor: '#fff',
                    pointBorderColor: '#6f9b82',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    borderWidth: 2.5
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: Object.assign({}, tooltip, { callbacks: { label: function (c) { return c.raw + ' hours'; } } }) },
                scales: {
                    x: { grid: { display: false }, border: { display: false } },
                    y: { beginAtZero: true, grid: { color: gridColor, drawTicks: false }, border: { display: false }, ticks: { callback: function (v) { return v + 'h'; }, padding: 8 } }
                }
            }
        });
    }

    var method = document.getElementById('analyticsMethodChart');
    if (method) {
        new Chart(method, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($distLabels) ?>,
                datasets: [{
                    data: <?= json_encode($distData) ?>,
                    backgroundColor: <?= json_encode(array_slice($methodColors, 0, max(1, count($distLabels)))) ?>,
                    borderWidth: 3,
                    borderColor: dark ? '#282933' : '#fff',
                    hoverOffset: 5
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                cutout: '72%',
                plugins: {
                    legend: { display: false },
                    tooltip: Object.assign({}, tooltip, { callbacks: { label: function (c) { return c.label + ': ' + minsLabel(c.raw); } } })
                }
            }
        });
    }

    var taskChart = document.getElementById('analyticsTaskChart');
    if (taskChart) {
        new Chart(taskChart, {
            type: 'doughnut',
            data: {
                labels: ['Completed', 'Open'],
                datasets: [{
                    data: [<?= $doneTasks ?>, <?= $openTasks ?>],
                    backgroundColor: ['#7FA88F', dark ? '#3a3b49' : '#eee9df'],
                    borderWidth: 3,
                    borderColor: dark ? '#282933' : '#fff',
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                cutout: '74%',
                plugins: {
                    legend: { display: false },
                    tooltip: Object.assign({}, tooltip, { callbacks: { label: function (c) { return c.label + ': ' + c.raw + ' tasks'; } } })
                }
            }
        });
    }
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
