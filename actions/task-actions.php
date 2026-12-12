<?php
require_once __DIR__ . '/../includes/app.php';
$user = require_login($pdo);

if (!is_post() || !verify_csrf()) {
    flash('danger', 'Your session expired. Please try again.');
    redirect('pages/tasks.php');
}

$action = $_POST['action'] ?? '';
$userId = (int) $user['id'];
$priorities = ['Low', 'Medium', 'High'];
$statuses = ['Pending', 'In Progress', 'Completed'];

if ($action === 'create' || $action === 'update') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category = trim($_POST['category'] ?? 'General');
    $priority = in_array($_POST['priority'] ?? '', $priorities, true) ? $_POST['priority'] : 'Medium';
    $status = in_array($_POST['status'] ?? '', $statuses, true) ? $_POST['status'] : 'Pending';
    $dueDate = valid_date($_POST['due_date'] ?? '') ? $_POST['due_date'] : null;
    $completedAt = $status === 'Completed' ? date('Y-m-d H:i:s') : null;

    if ($title === '') {
        flash('danger', 'A task needs a title.');
        redirect('pages/tasks.php' . ($action === 'update' ? '?edit=' . (int) ($_POST['task_id'] ?? 0) : '?new=1'));
    }
    $title = mb_substr($title, 0, 190);
    $category = $category === '' ? 'General' : mb_substr($category, 0, 60);
    $description = $description === '' ? null : mb_substr($description, 0, 2000);

    if ($action === 'create') {
        $stmt = $pdo->prepare('INSERT INTO tasks (user_id, title, description, category, priority, status, due_date, completed_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$userId, $title, $description, $category, $priority, $status, $dueDate, $completedAt]);
        flash('success', 'Task added. One step at a time.');
    } else {
        $taskId = (int) ($_POST['task_id'] ?? 0);
        // Preserve the original completion moment if the task stays completed.
        $existingStmt = $pdo->prepare('SELECT status, completed_at FROM tasks WHERE id = ? AND user_id = ?');
        $existingStmt->execute([$taskId, $userId]);
        $existing = $existingStmt->fetch();
        if (!$existing) {
            flash('danger', 'That task was not found.');
            redirect('pages/tasks.php');
        }
        if ($status === 'Completed') {
            $completedAt = $existing['status'] === 'Completed' && $existing['completed_at']
                ? $existing['completed_at'] : date('Y-m-d H:i:s');
        }
        $stmt = $pdo->prepare('UPDATE tasks SET title = ?, description = ?, category = ?, priority = ?, status = ?, due_date = ?, completed_at = ?
            WHERE id = ? AND user_id = ?');
        $stmt->execute([$title, $description, $category, $priority, $status, $dueDate, $completedAt, $taskId, $userId]);
        flash('success', 'Task updated.');
    }
    redirect('pages/tasks.php');
}

if ($action === 'toggle') {
    $taskId = (int) ($_POST['task_id'] ?? 0);
    $stmt = $pdo->prepare('SELECT status FROM tasks WHERE id = ? AND user_id = ?');
    $stmt->execute([$taskId, $userId]);
    $task = $stmt->fetch();
    if (!$task) {
        flash('danger', 'That task was not found.');
        redirect('pages/tasks.php');
    }
    if ($task['status'] === 'Completed') {
        $pdo->prepare("UPDATE tasks SET status = 'Pending', completed_at = NULL WHERE id = ? AND user_id = ?")
            ->execute([$taskId, $userId]);
        flash('info', 'Task reopened.');
    } else {
        $pdo->prepare("UPDATE tasks SET status = 'Completed', completed_at = NOW() WHERE id = ? AND user_id = ?")
            ->execute([$taskId, $userId]);
        flash('success', 'Nicely done — task completed.');
    }
    $returnFilter = $_POST['return_filter'] ?? '';
    $allowed = ['all', 'today', 'upcoming', 'completed', 'overdue'];
    $query = in_array($returnFilter, $allowed, true) ? '?filter=' . $returnFilter : '';
    redirect('pages/tasks.php' . $query);
}

if ($action === 'delete') {
    $taskId = (int) ($_POST['task_id'] ?? 0);
    $stmt = $pdo->prepare('DELETE FROM tasks WHERE id = ? AND user_id = ?');
    $stmt->execute([$taskId, $userId]);
    flash($stmt->rowCount() ? 'success' : 'danger', $stmt->rowCount() ? 'Task deleted.' : 'That task was not found.');
    redirect('pages/tasks.php');
}

flash('danger', 'Unknown task action.');
redirect('pages/tasks.php');
