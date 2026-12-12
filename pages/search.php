<?php
require_once __DIR__ . '/../includes/app.php';
$user = require_login($pdo);
$settings = get_user_settings($pdo, (int) $user['id']);
$userId = (int) $user['id'];

$activePage = 'search';
$pageTitle = 'Search';
$query = trim($_GET['q'] ?? '');
$notes = $tasks = $events = $methods = [];

if ($query !== '') {
    $like = '%' . $query . '%';

    $stmt = $pdo->prepare('SELECT id, title, content, tags, updated_at FROM notes
        WHERE user_id = ? AND (title LIKE ? OR content LIKE ? OR tags LIKE ?)
        ORDER BY updated_at DESC LIMIT 20');
    $stmt->execute([$userId, $like, $like, $like]);
    $notes = $stmt->fetchAll();

    $stmt = $pdo->prepare('SELECT * FROM tasks
        WHERE user_id = ? AND (title LIKE ? OR description LIKE ? OR category LIKE ?)
        ORDER BY status = "Completed", due_date IS NULL, due_date ASC LIMIT 20');
    $stmt->execute([$userId, $like, $like, $like]);
    $tasks = $stmt->fetchAll();

    $stmt = $pdo->prepare('SELECT * FROM calendar_events
        WHERE user_id = ? AND (title LIKE ? OR description LIKE ? OR category LIKE ?)
        ORDER BY event_date ASC LIMIT 20');
    $stmt->execute([$userId, $like, $like, $like]);
    $events = $stmt->fetchAll();

    $stmt = $pdo->prepare('SELECT * FROM study_methods
        WHERE name LIKE ? OR summary LIKE ? OR category LIKE ? OR overview LIKE ?
        ORDER BY sort_order LIMIT 12');
    $stmt->execute([$like, $like, $like, $like]);
    $methods = $stmt->fetchAll();
}

$totalResults = count($notes) + count($tasks) + count($events) + count($methods);

include __DIR__ . '/../includes/header.php';
?>

<section class="page-heading">
    <div>
        <span class="section-kicker"><i class="bi bi-search"></i> Find anything</span>
        <h1><?= $query !== '' ? 'Search results' : 'Search your space' ?></h1>
        <p><?= $query !== '' ? 'Results for “' . e($query) . '”.' : 'Look across notes, tasks, calendar events, and study methods.' ?></p>
    </div>
</section>

<form method="get" action="<?= url('pages/search.php') ?>" class="search-page-form">
    <i class="bi bi-search"></i>
    <input type="search" name="q" value="<?= e($query) ?>" placeholder="Type a title, topic, tag, category, or keyword…" autofocus>
    <button type="submit" class="btn btn-primary">Search</button>
</form>

<?php if ($query === ''): ?>
    <div class="search-suggestions">
        <span class="section-kicker">Try searching for</span>
        <div class="suggestion-chips">
            <?php foreach (['memory', 'accounting', 'midterm', 'research', 'chapter 4', 'flashcards'] as $suggestion): ?>
                <a class="filter-chip" href="<?= url('pages/search.php?q=' . urlencode($suggestion)) ?>"><?= e($suggestion) ?></a>
            <?php endforeach; ?>
        </div>
    </div>
<?php elseif ($totalResults === 0): ?>
    <div class="surface-card">
        <div class="empty-state">
            <span class="empty-icon"><i class="bi bi-search"></i></span>
            <h3>No results for “<?= e($query) ?>”</h3>
            <p>Check the spelling, try a shorter keyword, or search for a category like “Board Review”.</p>
            <a href="<?= url('pages/search.php') ?>" class="btn btn-soft">Start a new search</a>
        </div>
    </div>
<?php else: ?>
    <p class="search-count"><?= $totalResults ?> result<?= $totalResults === 1 ? '' : 's' ?> found</p>

    <div class="search-results">
        <?php if ($notes): ?>
            <section class="surface-card search-section">
                <div class="search-section-head">
                    <h2><i class="bi bi-journal-text"></i> Notes <span><?= count($notes) ?></span></h2>
                    <a href="<?= url('pages/notes.php') ?>" class="text-link">All notes</a>
                </div>
                <div class="search-result-list">
                    <?php foreach ($notes as $note): ?>
                        <?php $snippet = mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags($note['content'] ?? ''))), 0, 160); ?>
                        <a class="search-result" href="<?= url('pages/notes.php?edit=' . (int) $note['id']) ?>">
                            <span class="search-result-icon icon-lavender"><i class="bi bi-journal-text"></i></span>
                            <span class="search-result-copy">
                                <strong><?= e($note['title']) ?></strong>
                                <span><?= e($snippet) ?></span>
                                <em><?= e($note['tags'] ?: 'No tags') ?> · Updated <?= e(time_ago($note['updated_at'])) ?></em>
                            </span>
                            <i class="bi bi-arrow-right"></i>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($tasks): ?>
            <section class="surface-card search-section">
                <div class="search-section-head">
                    <h2><i class="bi bi-check2-square"></i> Tasks <span><?= count($tasks) ?></span></h2>
                    <a href="<?= url('pages/tasks.php') ?>" class="text-link">All tasks</a>
                </div>
                <div class="search-result-list">
                    <?php foreach ($tasks as $task): ?>
                        <a class="search-result" href="<?= url('pages/tasks.php?edit=' . (int) $task['id']) ?>">
                            <span class="search-result-icon <?= $task['status'] === 'Completed' ? 'icon-sage' : 'icon-blue' ?>"><i class="bi <?= $task['status'] === 'Completed' ? 'bi-check2-circle' : 'bi-circle' ?>"></i></span>
                            <span class="search-result-copy">
                                <strong><?= e($task['title']) ?></strong>
                                <span><?= e($task['description'] ?: 'No description') ?></span>
                                <em><?= e($task['priority']) ?> priority · <?= e($task['status']) ?><?= $task['due_date'] ? ' · ' . e(friendly_date($task['due_date'])) : '' ?></em>
                            </span>
                            <i class="bi bi-arrow-right"></i>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($events): ?>
            <section class="surface-card search-section">
                <div class="search-section-head">
                    <h2><i class="bi bi-calendar3"></i> Calendar events <span><?= count($events) ?></span></h2>
                    <a href="<?= url('pages/calendar.php') ?>" class="text-link">Open calendar</a>
                </div>
                <div class="search-result-list">
                    <?php foreach ($events as $event): ?>
                        <a class="search-result" href="<?= url('pages/calendar.php?view=day&date=' . urlencode($event['event_date'])) ?>">
                            <span class="search-result-icon icon-peach" style="--result-color: <?= e($event['color']) ?>"><i class="bi bi-calendar-event"></i></span>
                            <span class="search-result-copy">
                                <strong><?= e($event['title']) ?></strong>
                                <span><?= e($event['description'] ?: 'No description') ?></span>
                                <em><?= e(date('M j, Y', strtotime($event['event_date']))) ?><?= $event['start_time'] ? ' · ' . e(date('g:i A', strtotime($event['start_time']))) : '' ?> · <?= e($event['category']) ?></em>
                            </span>
                            <i class="bi bi-arrow-right"></i>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($methods): ?>
            <section class="surface-card search-section">
                <div class="search-section-head">
                    <h2><i class="bi bi-lightbulb"></i> Study methods <span><?= count($methods) ?></span></h2>
                    <a href="<?= url('pages/study-methods.php') ?>" class="text-link">All methods</a>
                </div>
                <div class="search-result-list">
                    <?php foreach ($methods as $method): ?>
                        <a class="search-result" href="<?= url('pages/method-details.php?slug=' . urlencode($method['slug'])) ?>">
                            <span class="search-result-icon" style="background: <?= e($method['accent']) ?>22; color: <?= e($method['accent']) ?>"><i class="bi <?= e($method['icon']) ?>"></i></span>
                            <span class="search-result-copy">
                                <strong><?= e($method['name']) ?></strong>
                                <span><?= e($method['summary']) ?></span>
                                <em><?= e($method['category']) ?> · <?= e($method['difficulty']) ?></em>
                            </span>
                            <i class="bi bi-arrow-right"></i>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
