<?php
require_once __DIR__ . '/../includes/app.php';
$user = require_login($pdo);
$settings = get_user_settings($pdo, (int) $user['id']);
$userId = (int) $user['id'];

$activePage = 'tasks';
$pageTitle = 'My Tasks';

$filter = $_GET['filter'] ?? 'all';
if (!in_array($filter, ['all', 'today', 'upcoming', 'completed', 'overdue'], true)) {
    $filter = 'all';
}
$search = trim($_GET['q'] ?? '');

$editTask = null;
if (!empty($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM tasks WHERE id = ? AND user_id = ?');
    $stmt->execute([(int) $_GET['edit'], $userId]);
    $editTask = $stmt->fetch() ?: null;
    if (!$editTask) {
        flash('danger', 'That task was not found.');
        redirect('pages/tasks.php');
    }
}

// Counts for the summary and tabs.
$countStmt = $pdo->prepare('SELECT
        COUNT(*) AS total,
        SUM(status = "Completed") AS completed,
        SUM(status <> "Completed" AND due_date = CURDATE()) AS due_today,
        SUM(status <> "Completed" AND due_date < CURDATE()) AS overdue,
        SUM(status = "In Progress") AS in_progress
    FROM tasks WHERE user_id = ?');
$countStmt->execute([$userId]);
$counts = $countStmt->fetch();
$totalTasks = (int) ($counts['total'] ?? 0);
$completedTasks = (int) ($counts['completed'] ?? 0);
$openTasks = $totalTasks - $completedTasks;
$progress = $totalTasks > 0 ? (int) round($completedTasks / $totalTasks * 100) : 0;

$tabCounts = [
    'all' => $totalTasks,
    'today' => (int) ($counts['due_today'] ?? 0),
    'upcoming' => 0,
    'completed' => $completedTasks,
    'overdue' => (int) ($counts['overdue'] ?? 0),
];
$upcomingCountStmt = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE user_id = ? AND status <> 'Completed' AND due_date > CURDATE()");
$upcomingCountStmt->execute([$userId]);
$tabCounts['upcoming'] = (int) $upcomingCountStmt->fetchColumn();

$filterUrl = function (string $f) use ($search): string {
    $params = ['filter' => $f];
    if ($search !== '') $params['q'] = $search;
    return url('pages/tasks.php?' . http_build_query($params));
};

// Build the task query.
$sql = 'SELECT * FROM tasks WHERE user_id = ?';
$params = [$userId];
if ($filter === 'today') {
    $sql .= ' AND due_date = CURDATE() AND status <> "Completed"';
} elseif ($filter === 'upcoming') {
    $sql .= ' AND due_date > CURDATE() AND status <> "Completed"';
} elseif ($filter === 'completed') {
    $sql .= ' AND status = "Completed"';
} elseif ($filter === 'overdue') {
    $sql .= ' AND due_date < CURDATE() AND status <> "Completed"';
}
if ($search !== '') {
    $sql .= ' AND (title LIKE ? OR description LIKE ? OR category LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
$sql .= ' ORDER BY status = "Completed", due_date IS NULL, due_date ASC,
    FIELD(priority, "High", "Medium", "Low"), created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tasks = $stmt->fetchAll();

$isEditing = $editTask !== null;
$modalOpen = $isEditing || isset($_GET['new']);
$formTask = $editTask ?: [
    'title' => '', 'description' => '', 'category' => '', 'priority' => 'Medium',
    'status' => 'Pending', 'due_date' => '',
];
$filterLabels = [
    'all' => 'All tasks', 'today' => "Today's tasks", 'upcoming' => 'Upcoming',
    'completed' => 'Completed', 'overdue' => 'Overdue',
];

$todayLine = $openTasks > 0
    ? "{$openTasks} open task" . ($openTasks === 1 ? '' : 's') . ". Choose the next one, not all of them."
    : 'Everything is clear. Take the win, then plan what matters next.';

include __DIR__ . '/../includes/header.php';
?>

<section class="page-heading">
    <div>
        <span class="section-kicker"><i class="bi bi-check2-square"></i> Gentle accountability</span>
        <h1>My tasks</h1>
        <p><?= e($todayLine) ?></p>
    </div>
    <div class="heading-actions">
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#taskModal" data-task-new>
            <i class="bi bi-plus-lg"></i> Add task
        </button>
    </div>
</section>

<section class="task-progress-card">
    <div class="task-progress-copy">
        <span class="section-kicker">Weekly workload</span>
        <h2><?= $completedTasks ?> of <?= $totalTasks ?> tasks complete</h2>
        <p><?= $openTasks === 0 && $totalTasks > 0 ? 'A clean slate. You showed up for yourself.' : 'Progress is counted in finished steps, not perfect days.' ?></p>
    </div>
    <div class="task-progress-visual">
        <div class="progress-ring-text"><strong><?= $progress ?>%</strong><span>complete</span></div>
        <div class="task-mini-stats">
            <span><i class="bi bi-circle"></i> <?= $openTasks ?> open</span>
            <span><i class="bi bi-check-circle"></i> <?= $completedTasks ?> done</span>
            <span class="<?= $tabCounts['overdue'] ? 'text-danger-soft' : '' ?>"><i class="bi bi-exclamation-circle"></i> <?= $tabCounts['overdue'] ?> overdue</span>
        </div>
    </div>
    <div class="progress app-progress task-progress-bar">
        <div class="progress-bar" style="width: <?= $progress ?>%"></div>
    </div>
</section>

<div class="toolbar-row task-toolbar">
    <div class="filter-chips">
        <?php foreach ($tabCounts as $key => $count): ?>
            <a href="<?= $filterUrl($key) ?>" class="filter-chip <?= $filter === $key ? 'active' : '' ?>">
                <?= e($filterLabels[$key]) ?> <span class="chip-count"><?= $count ?></span>
            </a>
        <?php endforeach; ?>
    </div>
    <form method="get" action="<?= url('pages/tasks.php') ?>" class="inline-search">
        <input type="hidden" name="filter" value="<?= e($filter) ?>">
        <i class="bi bi-search"></i>
        <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search tasks…">
        <button type="submit">Search</button>
    </form>
</div>

<section class="surface-card task-list-card">
    <div class="task-list-head">
        <div>
            <h2><?= e($filterLabels[$filter]) ?></h2>
            <span><?= count($tasks) ?> shown<?= $search ? ' for “' . e($search) . '”' : '' ?></span>
        </div>
        <span class="soft-pill"><i class="bi bi-sort-down"></i> Priority & due date</span>
    </div>

    <?php if ($tasks): ?>
        <div class="task-list">
            <?php foreach ($tasks as $task): ?>
                <?php
                $isComplete = $task['status'] === 'Completed';
                $dueDays = $task['due_date'] ? days_until($task['due_date']) : null;
                $isOverdue = !$isComplete && $dueDays !== null && $dueDays < 0;
                $isToday = !$isComplete && $dueDays === 0;
                $statusClass = strtolower(str_replace(' ', '-', $task['status']));
                ?>
                <div class="task-row <?= $isComplete ? 'is-complete' : '' ?> <?= $isOverdue ? 'is-overdue' : '' ?>" style="--priority-color: <?= $task['priority'] === 'High' ? '#D97B6C' : ($task['priority'] === 'Medium' ? '#C9A24D' : '#7FA88F') ?>">
                    <form method="post" action="<?= url('actions/task-actions.php') ?>" class="task-check-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="task_id" value="<?= (int) $task['id'] ?>">
                        <input type="hidden" name="return_filter" value="<?= e($filter) ?>">
                        <label class="task-checkbox" title="<?= $isComplete ? 'Reopen task' : 'Mark complete' ?>">
                            <input type="checkbox" <?= $isComplete ? 'checked' : '' ?> onchange="this.form.submit()">
                            <span><i class="bi bi-check-lg"></i></span>
                        </label>
                    </form>

                    <div class="task-copy">
                        <div class="task-title-line">
                            <h3><?= e($task['title']) ?></h3>
                            <span class="priority-dot" title="<?= e($task['priority']) ?> priority"></span>
                            <?php if ($isOverdue): ?><span class="mini-tag tag-overdue">Overdue</span><?php endif; ?>
                            <?php if ($isToday): ?><span class="mini-tag tag-today">Today</span><?php endif; ?>
                        </div>
                        <?php if ($task['description']): ?><p><?= e($task['description']) ?></p><?php endif; ?>
                        <div class="task-meta">
                            <span class="priority-label p-<?= strtolower($task['priority']) ?>"><?= e($task['priority']) ?></span>
                            <span><i class="bi bi-tag"></i> <?= e($task['category']) ?></span>
                            <?php if ($task['due_date']): ?>
                                <span class="<?= $isOverdue ? 'text-danger-soft' : '' ?>"><i class="bi bi-calendar3"></i> <?= e(friendly_date($task['due_date'])) ?><?= $isOverdue ? ' · ' . abs($dueDays) . 'd late' : '' ?></span>
                            <?php else: ?>
                                <span><i class="bi bi-calendar3"></i> No due date</span>
                            <?php endif; ?>
                            <span class="status-pill status-<?= e($statusClass) ?>"><?= e($task['status']) ?></span>
                        </div>
                    </div>

                    <div class="task-actions">
                        <a class="icon-btn-sm" href="<?= url('pages/tasks.php?edit=' . (int) $task['id'] . '&filter=' . $filter) ?>" aria-label="Edit task"><i class="bi bi-pencil"></i></a>
                        <form method="post" action="<?= url('actions/task-actions.php') ?>" data-confirm="Delete this task?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="task_id" value="<?= (int) $task['id'] ?>">
                            <button type="submit" class="icon-btn-sm danger" aria-label="Delete task"><i class="bi bi-trash3"></i></button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <span class="empty-icon"><i class="bi <?= $filter === 'completed' ? 'bi-check2-circle' : 'bi-clipboard-check' ?>"></i></span>
            <h3>
                <?php if ($search): ?>No tasks match “<?= e($search) ?>”
                <?php elseif ($filter === 'completed'): ?>No completed tasks yet
                <?php elseif ($filter === 'overdue'): ?>Nothing overdue — breathe
                <?php elseif ($filter === 'today'): ?>Today's list is clear
                <?php else: ?>A quiet task list
                <?php endif; ?>
            </h3>
            <p>
                <?php if ($filter === 'completed'): ?>Finish one small task and it will show up here.
                <?php elseif ($filter === 'overdue'): ?>You are on top of your deadlines.
                <?php else: ?>Add what matters, then choose the next small step.
                <?php endif; ?>
            </p>
            <?php if ($search): ?>
                <a href="<?= $filterUrl($filter) ?>" class="btn btn-soft">Clear search</a>
            <?php else: ?>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#taskModal" data-task-new><i class="bi bi-plus-lg"></i> Add a task</button>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>

<!-- Task modal -->
<div class="modal fade" id="taskModal" tabindex="-1" aria-labelledby="taskModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content app-modal">
            <div class="modal-header">
                <div>
                    <span class="section-kicker"><?= $isEditing ? 'Edit task' : 'New task' ?></span>
                    <h2 class="modal-title" id="taskModalLabel"><?= $isEditing ? 'Adjust the plan' : 'What needs doing?' ?></h2>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="<?= url('actions/task-actions.php') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $isEditing ? 'update' : 'create' ?>">
                <?php if ($isEditing): ?><input type="hidden" name="task_id" value="<?= (int) $editTask['id'] ?>"><?php endif; ?>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label" for="taskTitle">Task title</label>
                        <input type="text" class="form-control" id="taskTitle" name="title" maxlength="190" value="<?= e($formTask['title']) ?>" placeholder="e.g. Review Chapter 4 notes" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="taskDescription">Description <span>(optional)</span></label>
                        <textarea class="form-control" id="taskDescription" name="description" rows="2" maxlength="2000" placeholder="Add the detail your future self will need."><?= e($formTask['description'] ?? '') ?></textarea>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="taskCategory">Category</label>
                            <input type="text" class="form-control" id="taskCategory" name="category" list="taskCategoryList" maxlength="60" value="<?= e($formTask['category'] ?? '') ?>" placeholder="Board Review">
                            <datalist id="taskCategoryList">
                                <option value="Board Review"><option value="Assignment"><option value="Project"><option value="Reading"><option value="Class"><option value="Personal"><option value="General">
                            </datalist>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="taskDue">Due date</label>
                            <input type="date" class="form-control" id="taskDue" name="due_date" value="<?= e($formTask['due_date'] ?? '') ?>" data-date-input>
                            <div class="date-shortcuts">
                                <button type="button" data-date-shortcut="today">Today</button>
                                <button type="button" data-date-shortcut="tomorrow">Tomorrow</button>
                                <button type="button" data-date-shortcut="clear">Clear</button>
                            </div>
                        </div>
                    </div>
                    <div class="row g-3 mt-0">
                        <div class="col-md-4">
                            <label class="form-label" for="taskPriority">Priority</label>
                            <select class="form-select" id="taskPriority" name="priority">
                                <option value="Low" <?= $formTask['priority'] === 'Low' ? 'selected' : '' ?>>Low</option>
                                <option value="Medium" <?= $formTask['priority'] === 'Medium' ? 'selected' : '' ?>>Medium</option>
                                <option value="High" <?= $formTask['priority'] === 'High' ? 'selected' : '' ?>>High</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="taskStatus">Status</label>
                            <select class="form-select" id="taskStatus" name="status">
                                <option value="Pending" <?= $formTask['status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="In Progress" <?= $formTask['status'] === 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                                <option value="Completed" <?= $formTask['status'] === 'Completed' ? 'selected' : '' ?>>Completed</option>
                            </select>
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <div class="priority-hint">
                                <span class="priority-dot" style="background:#D97B6C"></span> High
                                <span class="priority-dot" style="background:#C9A24D"></span> Medium
                                <span class="priority-dot" style="background:#7FA88F"></span> Low
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer app-modal-footer">
                    <button type="button" class="btn btn-quiet" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check2"></i> <?= $isEditing ? 'Save changes' : 'Add task' ?></button>
                    <?php if ($isEditing): ?>
                        <button type="submit" form="taskDeleteForm" class="btn btn-danger-soft ms-auto"><i class="bi bi-trash3"></i> Delete</button>
                    <?php endif; ?>
                </div>
            </form>
            <?php if ($isEditing): ?>
                <form method="post" action="<?= url('actions/task-actions.php') ?>" id="taskDeleteForm" data-confirm="Delete this task?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="task_id" value="<?= (int) $editTask['id'] ?>">
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
window.STUDYSPACE_TASKS = { open: <?= $modalOpen ? 'true' : 'false' ?> };
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
