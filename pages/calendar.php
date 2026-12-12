<?php
require_once __DIR__ . '/../includes/app.php';
$user = require_login($pdo);
$settings = get_user_settings($pdo, (int) $user['id']);
$userId = (int) $user['id'];

$activePage = 'calendar';
$pageTitle = 'Calendar';

$view = in_array($_GET['view'] ?? '', ['month', 'week', 'day'], true) ? $_GET['view'] : 'month';
$dateStr = valid_date($_GET['date'] ?? '') ? $_GET['date'] : date('Y-m-d');
$focus = new DateTime($dateStr);
$today = date('Y-m-d');

$calUrl = function (string $v, string $d): string {
    return url('pages/calendar.php?view=' . $v . '&date=' . urlencode($d));
};

$categoryColors = [
    'Examination' => '#8B7EC8',
    'Quiz' => '#7EA2C9',
    'Assignment' => '#D49AA8',
    'Project' => '#C9A24D',
    'Deadline' => '#D97B6C',
    'Study Session' => '#7FA88F',
    'Personal' => '#E8B08A',
];

// Work out the date window and period label.
if ($view === 'month') {
    $monthStart = new DateTime($focus->format('Y-m-01'));
    $rangeStart = clone $monthStart;
    $rangeStart->modify('-' . (int) $monthStart->format('w') . ' days');
    $rangeEnd = clone $rangeStart;
    $rangeEnd->modify('+41 days');
    $periodLabel = $monthStart->format('F Y');
    $prevDate = (clone $monthStart)->modify('-1 month')->format('Y-m-d');
    $nextDate = (clone $monthStart)->modify('+1 month')->format('Y-m-d');
    $currentAnchor = $monthStart->format('Y-m-d');
} elseif ($view === 'week') {
    $rangeStart = clone $focus;
    $rangeStart->modify('-' . (int) $focus->format('w') . ' days');
    $rangeEnd = clone $rangeStart;
    $rangeEnd->modify('+6 days');
    $periodLabel = $rangeStart->format('M j') . ' – ' . $rangeEnd->format('M j, Y');
    $prevDate = (clone $rangeStart)->modify('-7 days')->format('Y-m-d');
    $nextDate = (clone $rangeStart)->modify('+7 days')->format('Y-m-d');
    $currentAnchor = $focus->format('Y-m-d');
} else {
    $rangeStart = clone $focus;
    $rangeEnd = clone $focus;
    $periodLabel = $focus->format('l, F j, Y');
    $prevDate = (clone $focus)->modify('-1 day')->format('Y-m-d');
    $nextDate = (clone $focus)->modify('+1 day')->format('Y-m-d');
    $currentAnchor = $focus->format('Y-m-d');
}

$startStr = $rangeStart->format('Y-m-d');
$endStr = $rangeEnd->format('Y-m-d');

$stmt = $pdo->prepare('SELECT * FROM calendar_events WHERE user_id = ? AND event_date BETWEEN ? AND ? ORDER BY event_date, start_time IS NULL, start_time, title');
$stmt->execute([$userId, $startStr, $endStr]);
$events = $stmt->fetchAll();

$eventsByDate = [];
foreach ($events as $event) {
    $eventsByDate[$event['event_date']][] = $event;
}

$examDates = [];
foreach ($events as $event) {
    if ($event['category'] === 'Examination') {
        $examDates[$event['event_date']] = true;
    }
}

$upcomingStmt = $pdo->prepare('SELECT * FROM calendar_events WHERE user_id = ? AND event_date >= CURDATE() ORDER BY event_date, start_time LIMIT 6');
$upcomingStmt->execute([$userId]);
$upcoming = $upcomingStmt->fetchAll();

$examStmt = $pdo->prepare("SELECT * FROM calendar_events WHERE user_id = ? AND category IN ('Examination', 'Quiz') AND event_date >= CURDATE() ORDER BY event_date LIMIT 3");
$examStmt->execute([$userId]);
$upcomingExams = $examStmt->fetchAll();

$newDate = valid_date($_GET['date'] ?? '') ? $_GET['date'] : date('Y-m-d');
$eventCategories = array_keys($categoryColors);

/** Renders one event chip (used by month/week views). */
function event_chip(array $event): void
{
    $time = $event['start_time'] ? date('g:i A', strtotime($event['start_time'])) : 'All day';
    ?>
    <button type="button" class="cal-event <?= $event['category'] === 'Examination' ? 'is-exam' : '' ?>"
            style="--event-color: <?= e($event['color']) ?>"
            data-event
            data-id="<?= (int) $event['id'] ?>"
            data-title="<?= e($event['title']) ?>"
            data-description="<?= e($event['description'] ?? '') ?>"
            data-date="<?= e($event['event_date']) ?>"
            data-start="<?= e($event['start_time'] ? substr($event['start_time'], 0, 5) : '') ?>"
            data-end="<?= e($event['end_time'] ? substr($event['end_time'], 0, 5) : '') ?>"
            data-category="<?= e($event['category']) ?>"
            data-color="<?= e($event['color']) ?>">
        <span class="cal-event-dot"></span>
        <span class="cal-event-time"><?= e($time) ?></span>
        <span class="cal-event-title"><?= e($event['title']) ?></span>
    </button>
    <?php
}

include __DIR__ . '/../includes/header.php';
?>

<section class="page-heading">
    <div>
        <span class="section-kicker"><i class="bi bi-calendar3"></i> Plan with breathing room</span>
        <h1>Academic calendar</h1>
        <p>Exams, deadlines, study blocks, and life — all in one honest view of your week.</p>
    </div>
    <div class="heading-actions">
        <a href="<?= url('pages/calendar.php?new=1&date=' . $currentAnchor) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Add event</a>
    </div>
</section>

<section class="surface-card calendar-surface">
    <div class="calendar-toolbar">
        <div class="view-switch" role="group" aria-label="Calendar view">
            <a href="<?= $calUrl('month', $currentAnchor) ?>" class="<?= $view === 'month' ? 'active' : '' ?>">Month</a>
            <a href="<?= $calUrl('week', $currentAnchor) ?>" class="<?= $view === 'week' ? 'active' : '' ?>">Week</a>
            <a href="<?= $calUrl('day', $currentAnchor) ?>" class="<?= $view === 'day' ? 'active' : '' ?>">Day</a>
        </div>

        <div class="calendar-nav">
            <a href="<?= $calUrl($view, $prevDate) ?>" class="icon-btn-sm" aria-label="Previous period"><i class="bi bi-chevron-left"></i></a>
            <a href="<?= $calUrl($view, $today) ?>" class="today-btn">Today</a>
            <a href="<?= $calUrl($view, $nextDate) ?>" class="icon-btn-sm" aria-label="Next period"><i class="bi bi-chevron-right"></i></a>
            <h2 class="calendar-period"><?= e($periodLabel) ?></h2>
        </div>

        <div class="calendar-key">
            <span><i style="background:#8B7EC8"></i> Exam</span>
            <span><i style="background:#7FA88F"></i> Study</span>
            <span><i style="background:#D97B6C"></i> Deadline</span>
        </div>
    </div>

    <?php if ($view === 'month'): ?>
        <div class="month-calendar">
            <div class="month-weekdays">
                <?php foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $dayName): ?>
                    <span><?= $dayName ?></span>
                <?php endforeach; ?>
            </div>
            <div class="month-grid">
                <?php
                $cursor = clone $rangeStart;
                $todayCell = false;
                for ($i = 0; $i < 42; $i++):
                    $cellDate = $cursor->format('Y-m-d');
                    $inMonth = $cursor->format('m') === $monthStart->format('m');
                    $isToday = $cellDate === $today;
                    $dayEvents = $eventsByDate[$cellDate] ?? [];
                ?>
                    <div class="month-cell <?= $inMonth ? '' : 'is-outside' ?> <?= $isToday ? 'is-today' : '' ?> <?= isset($examDates[$cellDate]) ? 'has-exam' : '' ?>">
                        <div class="month-cell-head">
                            <a class="month-day-number" href="<?= $calUrl('day', $cellDate) ?>"><?= (int) $cursor->format('j') ?></a>
                            <a class="month-add" href="<?= url('pages/calendar.php?new=1&date=' . $cellDate) ?>" aria-label="Add event on <?= e($cellDate) ?>"><i class="bi bi-plus"></i></a>
                        </div>
                        <div class="month-events">
                            <?php foreach (array_slice($dayEvents, 0, 3) as $event) {
                                event_chip($event);
                            } ?>
                            <?php if (count($dayEvents) > 3): ?>
                                <a href="<?= $calUrl('day', $cellDate) ?>" class="cal-more">+<?= count($dayEvents) - 3 ?> more</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php
                    $cursor->modify('+1 day');
                endfor;
                ?>
            </div>
        </div>
    <?php elseif ($view === 'week'): ?>
        <div class="week-calendar">
            <?php
            $weekCursor = clone $rangeStart;
            for ($i = 0; $i < 7; $i++):
                $dayKey = $weekCursor->format('Y-m-d');
                $isToday = $dayKey === $today;
                $dayEvents = $eventsByDate[$dayKey] ?? [];
            ?>
                <div class="week-day <?= $isToday ? 'is-today' : '' ?>">
                    <div class="week-day-head">
                        <span><?= $weekCursor->format('D') ?></span>
                        <strong><?= $weekCursor->format('j') ?></strong>
                        <a href="<?= url('pages/calendar.php?new=1&date=' . $dayKey) ?>" class="month-add" aria-label="Add event"><i class="bi bi-plus"></i></a>
                    </div>
                    <div class="week-day-events">
                        <?php if ($dayEvents): ?>
                            <?php foreach ($dayEvents as $event): ?>
                                <div class="week-event-wrap">
                                    <?php event_chip($event); ?>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <span class="week-empty">Free</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php
                $weekCursor->modify('+1 day');
            endfor;
            ?>
        </div>
    <?php else: ?>
        <?php
        $dayEvents = $eventsByDate[$focus->format('Y-m-d')] ?? [];
        $isToday = $focus->format('Y-m-d') === $today;
        ?>
        <div class="day-view">
            <div class="day-view-head">
                <div class="day-big">
                    <span><?= e($focus->format('D')) ?></span>
                    <strong><?= e($focus->format('j')) ?></strong>
                </div>
                <div>
                    <h2><?= $isToday ? 'Today' : e($focus->format('l')) ?><?= $isToday ? ', ' . e($focus->format('F j')) : '' ?></h2>
                    <p><?= count($dayEvents) ?> event<?= count($dayEvents) === 1 ? '' : 's' ?> scheduled</p>
                </div>
                <a href="<?= url('pages/calendar.php?new=1&date=' . $focus->format('Y-m-d')) ?>" class="btn btn-soft btn-sm"><i class="bi bi-plus-lg"></i> Add to this day</a>
            </div>
            <?php if ($dayEvents): ?>
                <div class="day-event-list">
                    <?php foreach ($dayEvents as $event): ?>
                        <button type="button" class="day-event"
                                style="--event-color: <?= e($event['color']) ?>"
                                data-event
                                data-id="<?= (int) $event['id'] ?>"
                                data-title="<?= e($event['title']) ?>"
                                data-description="<?= e($event['description'] ?? '') ?>"
                                data-date="<?= e($event['event_date']) ?>"
                                data-start="<?= e($event['start_time'] ? substr($event['start_time'], 0, 5) : '') ?>"
                                data-end="<?= e($event['end_time'] ? substr($event['end_time'], 0, 5) : '') ?>"
                                data-category="<?= e($event['category']) ?>"
                                data-color="<?= e($event['color']) ?>">
                            <span class="day-event-time">
                                <?php if ($event['start_time']): ?>
                                    <?= e(date('g:i A', strtotime($event['start_time']))) ?>
                                    <?php if ($event['end_time']): ?><small><?= e(date('g:i A', strtotime($event['end_time']))) ?></small><?php endif; ?>
                                <?php else: ?>
                                    All day
                                <?php endif; ?>
                            </span>
                            <span class="day-event-bar"></span>
                            <span class="day-event-copy">
                                <strong><?= e($event['title']) ?></strong>
                                <span><?= e($event['category']) ?><?php if ($event['description']): ?> · <?= e($event['description']) ?><?php endif; ?></span>
                            </span>
                            <i class="bi bi-pencil"></i>
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <span class="empty-icon"><i class="bi bi-calendar2-plus"></i></span>
                    <h3>This day is open</h3>
                    <p>Add an exam, deadline, or a protected study block.</p>
                    <a href="<?= url('pages/calendar.php?new=1&date=' . $focus->format('Y-m-d')) ?>" class="btn btn-soft">Add an event</a>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>

<div class="row g-4 mt-1">
    <div class="col-lg-7">
        <section class="surface-card h-100">
            <div class="card-heading">
                <div>
                    <span class="section-kicker">Coming up</span>
                    <h2>Upcoming events</h2>
                </div>
                <a href="<?= $calUrl('month', $today) ?>" class="text-link">This month <i class="bi bi-arrow-right"></i></a>
            </div>
            <?php if ($upcoming): ?>
                <div class="upcoming-compact-list">
                    <?php foreach ($upcoming as $event): ?>
                        <button type="button" class="upcoming-event"
                                data-event
                                data-id="<?= (int) $event['id'] ?>"
                                data-title="<?= e($event['title']) ?>"
                                data-description="<?= e($event['description'] ?? '') ?>"
                                data-date="<?= e($event['event_date']) ?>"
                                data-start="<?= e($event['start_time'] ? substr($event['start_time'], 0, 5) : '') ?>"
                                data-end="<?= e($event['end_time'] ? substr($event['end_time'], 0, 5) : '') ?>"
                                data-category="<?= e($event['category']) ?>"
                                data-color="<?= e($event['color']) ?>">
                            <span class="upcoming-date">
                                <strong><?= e(date('d', strtotime($event['event_date']))) ?></strong>
                                <span><?= e(strtoupper(date('M', strtotime($event['event_date'])))) ?></span>
                            </span>
                            <span class="upcoming-copy">
                                <strong><?= e($event['title']) ?></strong>
                                <span><i class="bi bi-clock"></i> <?= e($event['start_time'] ? date('g:i A', strtotime($event['start_time'])) : 'All day') ?> · <?= e($event['category']) ?></span>
                            </span>
                            <span class="upcoming-when"><?= e(countdown_label($event['event_date'])) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state compact">
                    <span class="empty-icon"><i class="bi bi-calendar-heart"></i></span>
                    <h3>Nothing ahead yet</h3>
                    <p>Add the dates that matter and they will appear here.</p>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <div class="col-lg-5">
        <section class="surface-card h-100">
            <div class="card-heading">
                <div>
                    <span class="section-kicker">Exam radar</span>
                    <h2>Next assessments</h2>
                </div>
                <span class="overview-icon icon-lavender"><i class="bi bi-mortarboard"></i></span>
            </div>
            <?php if ($upcomingExams): ?>
                <div class="exam-radar-list">
                    <?php foreach ($upcomingExams as $exam): ?>
                        <?php $days = days_until($exam['event_date']); ?>
                        <a class="exam-radar-row" href="<?= $calUrl('day', $exam['event_date']) ?>">
                            <span class="exam-radar-countdown <?= $days !== null && $days <= 2 ? 'urgent' : '' ?>">
                                <strong><?= $days !== null ? max(0, $days) : '—' ?></strong>
                                <span>days</span>
                            </span>
                            <span class="exam-radar-copy">
                                <strong><?= e($exam['title']) ?></strong>
                                <span><?= e(date('D, M j', strtotime($exam['event_date']))) ?><?= $exam['start_time'] ? ' · ' . e(date('g:i A', strtotime($exam['start_time']))) : '' ?></span>
                            </span>
                            <span class="mini-tag <?= $exam['category'] === 'Quiz' ? 'tag-quiz' : 'tag-exam' ?>"><?= e($exam['category']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state compact">
                    <span class="empty-icon"><i class="bi bi-sun"></i></span>
                    <h3>No exams on the radar</h3>
                    <p>Enjoy the clear space, or add your next assessment.</p>
                </div>
            <?php endif; ?>
            <div class="calendar-tip">
                <i class="bi bi-lightbulb"></i>
                <p>Block study time like an appointment. A 90-minute session on the calendar is easier to protect than a vague plan.</p>
            </div>
        </section>
    </div>
</div>

<!-- Add / edit event modal -->
<div class="modal fade" id="eventModal" tabindex="-1" aria-labelledby="eventModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content app-modal">
            <div class="modal-header">
                <div>
                    <span class="section-kicker">Calendar</span>
                    <h2 class="modal-title" id="eventModalLabel">Add event</h2>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="<?= url('actions/calendar-actions.php') ?>" data-event-form>
                <?= csrf_field() ?>
                <input type="hidden" name="event_id" value="" data-field="id">
                <input type="hidden" name="return_view" value="<?= e($view) ?>">
                <input type="hidden" name="return_date" value="<?= e($currentAnchor) ?>">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="eventTitle" class="form-label">Event title</label>
                        <input type="text" class="form-control" id="eventTitle" name="title" maxlength="190" placeholder="e.g. Midterm exam in Cognitive Psychology" required data-field="title">
                    </div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label" for="eventDate">Date</label>
                            <input type="date" class="form-control" id="eventDate" name="event_date" required data-field="date">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="eventStart">Start time</label>
                            <input type="time" class="form-control" id="eventStart" name="start_time" data-field="start">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="eventEnd">End time</label>
                            <input type="time" class="form-control" id="eventEnd" name="end_time" data-field="end">
                        </div>
                    </div>
                    <div class="row g-3 mt-0">
                        <div class="col-md-7">
                            <label class="form-label" for="eventCategory">Category</label>
                            <select class="form-select" id="eventCategory" name="category" data-field="category">
                                <?php foreach ($eventCategories as $cat): ?>
                                    <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label" for="eventColor">Color indicator</label>
                            <div class="color-input-wrap">
                                <input type="color" class="form-control form-control-color" id="eventColor" name="color" value="#8B7EC8" data-field="color" title="Choose event color">
                                <span class="color-help">Choose a color for this event</span>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="eventDescription">Description <span>(optional)</span></label>
                        <textarea class="form-control" id="eventDescription" name="description" rows="3" maxlength="2000" placeholder="Room, coverage, reminders, or why this matters." data-field="description"></textarea>
                    </div>
                </div>
                <div class="modal-footer app-modal-footer">
                    <button type="button" class="btn btn-quiet" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" data-submit-label><i class="bi bi-calendar-check"></i> Save event</button>
                    <button type="submit" form="eventDeleteForm" class="btn btn-danger-soft ms-auto" data-delete-event hidden><i class="bi bi-trash3"></i> Delete</button>
                </div>
            </form>
            <form method="post" action="<?= url('actions/calendar-actions.php') ?>" id="eventDeleteForm" data-confirm="Delete this event? This cannot be undone.">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="event_id" value="" data-delete-id>
                <input type="hidden" name="return_view" value="<?= e($view) ?>">
                <input type="hidden" name="return_date" value="<?= e($currentAnchor) ?>">
            </form>
        </div>
    </div>
</div>

<script>
window.STUDYSPACE_CALENDAR = {
    openNew: <?= isset($_GET['new']) ? 'true' : 'false' ?>,
    newDate: <?= json_encode($newDate) ?>,
    colors: <?= json_encode($categoryColors) ?>
};
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
