<?php
require_once __DIR__ . '/../includes/app.php';
$user = require_login($pdo);

if (!is_post()) {
    redirect('pages/notes.php');
}
if (!verify_csrf()) {
    flash('danger', 'Your session expired. Please try again.');
    redirect('pages/notes.php');
}

$action = $_POST['action'] ?? '';
$userId = (int) $user['id'];

/** Ensure a category belongs to the signed-in user. */
function owned_category(PDO $pdo, int $categoryId, int $userId): ?int
{
    if ($categoryId <= 0) return null;
    $stmt = $pdo->prepare('SELECT id FROM note_categories WHERE id = ? AND user_id = ?');
    $stmt->execute([$categoryId, $userId]);
    $id = $stmt->fetchColumn();
    return $id ? (int) $id : null;
}

if ($action === 'create' || $action === 'update') {
    $title = trim($_POST['title'] ?? '');
    $content = sanitize_note_html((string) ($_POST['content'] ?? ''));
    $tags = normalize_tags((string) ($_POST['tags'] ?? ''));
    $categoryId = owned_category($pdo, (int) ($_POST['category_id'] ?? 0), $userId);
    $isPinned = !empty($_POST['is_pinned']) ? 1 : 0;

    if ($title === '') {
        flash('danger', 'Give your note a title before saving.');
        redirect('pages/notes.php' . ($action === 'update' ? '?edit=' . (int) ($_POST['note_id'] ?? 0) : '?new=1'));
    }
    $title = mb_substr($title, 0, 190);

    if ($action === 'create') {
        $stmt = $pdo->prepare('INSERT INTO notes (user_id, category_id, title, content, tags, is_pinned) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$userId, $categoryId, $title, $content, $tags ?: null, $isPinned]);
        flash('success', 'Note created. Your ideas are saved.');
    } else {
        $noteId = (int) ($_POST['note_id'] ?? 0);
        $stmt = $pdo->prepare('UPDATE notes SET category_id = ?, title = ?, content = ?, tags = ?, is_pinned = ? WHERE id = ? AND user_id = ?');
        $stmt->execute([$categoryId, $title, $content, $tags ?: null, $isPinned, $noteId, $userId]);
        if ($stmt->rowCount() === 0) {
            // Could be no changed values; verify ownership.
            $check = $pdo->prepare('SELECT id FROM notes WHERE id = ? AND user_id = ?');
            $check->execute([$noteId, $userId]);
            if (!$check->fetchColumn()) {
                flash('danger', 'That note was not found.');
                redirect('pages/notes.php');
            }
        }
        flash('success', 'Note updated.');
    }
    redirect('pages/notes.php');
}

if ($action === 'delete') {
    $noteId = (int) ($_POST['note_id'] ?? 0);
    $stmt = $pdo->prepare('DELETE FROM notes WHERE id = ? AND user_id = ?');
    $stmt->execute([$noteId, $userId]);
    flash($stmt->rowCount() ? 'success' : 'danger', $stmt->rowCount() ? 'Note deleted.' : 'That note was not found.');
    redirect('pages/notes.php');
}

if ($action === 'pin') {
    $noteId = (int) ($_POST['note_id'] ?? 0);
    $stmt = $pdo->prepare('UPDATE notes SET is_pinned = 1 - is_pinned WHERE id = ? AND user_id = ?');
    $stmt->execute([$noteId, $userId]);
    flash('success', $stmt->rowCount() ? 'Note pin updated.' : 'That note was not found.');
    redirect('pages/notes.php' . (isset($_POST['category']) ? '?category=' . (int) $_POST['category'] : ''));
}

if ($action === 'add_category') {
    $name = trim($_POST['name'] ?? '');
    $color = $_POST['color'] ?? '#8B7EC8';
    if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
        $color = '#8B7EC8';
    }
    if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
        flash('danger', 'Category names should be 2 to 80 characters.');
    } else {
        try {
            $stmt = $pdo->prepare('INSERT INTO note_categories (user_id, name, color) VALUES (?, ?, ?)');
            $stmt->execute([$userId, $name, $color]);
            flash('success', 'Category added.');
        } catch (PDOException $e) {
            flash('danger', 'That category already exists.');
        }
    }
    redirect('pages/notes.php');
}

flash('danger', 'Unknown note action.');
redirect('pages/notes.php');
