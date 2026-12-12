<?php
require_once __DIR__ . '/../includes/app.php';
$user = require_login($pdo);
$settings = get_user_settings($pdo, (int) $user['id']);
$userId = (int) $user['id'];

$activePage = 'notes';
$pageTitle = 'My Notes';

$search = trim($_GET['q'] ?? '');
$categoryFilter = isset($_GET['category']) ? (int) $_GET['category'] : 0;

$catStmt = $pdo->prepare('SELECT * FROM note_categories WHERE user_id = ? ORDER BY name');
$catStmt->execute([$userId]);
$categories = $catStmt->fetchAll();
$categoryMap = [];
foreach ($categories as $category) {
    $categoryMap[(int) $category['id']] = $category;
}

$countStmt = $pdo->prepare('SELECT category_id, COUNT(*) AS total FROM notes WHERE user_id = ? GROUP BY category_id');
$countStmt->execute([$userId]);
$categoryCounts = [];
$totalNotes = 0;
foreach ($countStmt->fetchAll() as $row) {
    $categoryCounts[$row['category_id'] ? (int) $row['category_id'] : 0] = (int) $row['total'];
    $totalNotes += (int) $row['total'];
}
$pinnedStmt = $pdo->prepare('SELECT COUNT(*) FROM notes WHERE user_id = ? AND is_pinned = 1');
$pinnedStmt->execute([$userId]);
$pinnedCount = (int) $pinnedStmt->fetchColumn();

$editNote = null;
if (!empty($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM notes WHERE id = ? AND user_id = ?');
    $stmt->execute([(int) $_GET['edit'], $userId]);
    $editNote = $stmt->fetch() ?: null;
    if (!$editNote) {
        flash('danger', 'That note was not found.');
        redirect('pages/notes.php');
    }
}

$sql = 'SELECT * FROM notes WHERE user_id = ?';
$params = [$userId];
if ($categoryFilter > 0) {
    $sql .= ' AND category_id = ?';
    $params[] = $categoryFilter;
}
if ($search !== '') {
    $sql .= ' AND (title LIKE ? OR content LIKE ? OR tags LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
$sql .= ' ORDER BY is_pinned DESC, updated_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$notes = $stmt->fetchAll();

$isEditing = $editNote !== null;
$modalOpen = $isEditing || isset($_GET['new']);
$editorContent = $isEditing ? $editNote['content'] : '';
$editorTitle = $isEditing ? $editNote['title'] : '';
$editorTags = $isEditing ? ($editNote['tags'] ?? '') : '';
$editorCategory = $isEditing ? (int) ($editNote['category_id'] ?? 0) : ($categoryFilter ?: 0);
$editorPinned = $isEditing ? (int) $editNote['is_pinned'] : 0;

$activeCategory = $categoryFilter > 0 ? ($categoryMap[$categoryFilter] ?? null) : null;

include __DIR__ . '/../includes/header.php';
?>

<section class="page-heading">
    <div>
        <span class="section-kicker"><i class="bi bi-journal-text"></i> Your thinking space</span>
        <h1>My notes</h1>
        <p>Class notes, review sheets, and reminders — organized without getting in your way.</p>
    </div>
    <div class="heading-actions">
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#noteModal" data-note-new>
            <i class="bi bi-plus-lg"></i> New note
        </button>
    </div>
</section>

<div class="notes-layout">
    <aside class="notes-sidebar">
        <div class="surface-card notes-side-card">
            <div class="notes-side-head">
                <span class="section-kicker">Categories</span>
                <button type="button" class="icon-btn-sm" data-bs-toggle="modal" data-bs-target="#categoryModal" aria-label="Add category"><i class="bi bi-plus-lg"></i></button>
            </div>
            <nav class="category-nav">
                <a href="<?= url('pages/notes.php') ?>" class="<?= $categoryFilter === 0 ? 'active' : '' ?>">
                    <span class="cat-name"><i class="bi bi-collection"></i> All notes</span>
                    <span class="cat-count"><?= $totalNotes ?></span>
                </a>
                <?php foreach ($categories as $cat): ?>
                    <a href="<?= url('pages/notes.php?category=' . (int) $cat['id']) ?>" class="<?= $categoryFilter === (int) $cat['id'] ? 'active' : '' ?>">
                        <span class="cat-name"><i class="cat-dot" style="background: <?= e($cat['color']) ?>"></i> <?= e($cat['name']) ?></span>
                        <span class="cat-count"><?= $categoryCounts[(int) $cat['id']] ?? 0 ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
            <div class="notes-side-stats">
                <div><i class="bi bi-pin-angle"></i><strong><?= $pinnedCount ?></strong><span>Pinned</span></div>
                <div><i class="bi bi-journal"></i><strong><?= $totalNotes ?></strong><span>Total</span></div>
            </div>
        </div>

        <div class="notes-tip">
            <i class="bi bi-lightbulb"></i>
            <p>Try the <strong>Cornell layout</strong> in your class notes: cues on the left, notes on the right, summary at the bottom.</p>
            <a href="<?= url('pages/method-details.php?slug=cornell-note-taking') ?>">Learn the method</a>
        </div>
    </aside>

    <div class="notes-main">
        <div class="notes-toolbar">
            <form method="get" action="<?= url('pages/notes.php') ?>" class="notes-search">
                <?php if ($categoryFilter): ?><input type="hidden" name="category" value="<?= $categoryFilter ?>"><?php endif; ?>
                <i class="bi bi-search"></i>
                <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search titles, content, or tags…">
                <?php if ($search): ?><a href="<?= url('pages/notes.php' . ($categoryFilter ? '?category=' . $categoryFilter : '')) ?>" class="search-clear" aria-label="Clear search"><i class="bi bi-x-lg"></i></a><?php endif; ?>
            </form>
            <span class="result-count"><?= count($notes) ?> note<?= count($notes) === 1 ? '' : 's' ?><?= $activeCategory ? ' in ' . e($activeCategory['name']) : '' ?></span>
        </div>

        <?php if ($notes): ?>
            <div class="notes-grid">
                <?php foreach ($notes as $note): ?>
                    <?php
                    $noteCategory = $note['category_id'] ? ($categoryMap[(int) $note['category_id']] ?? null) : null;
                    $plain = trim(preg_replace('/\s+/', ' ', strip_tags($note['content'] ?? '')));
                    $excerpt = mb_substr($plain, 0, 190);
                    ?>
                    <article class="note-card <?= $note['is_pinned'] ? 'is-pinned' : '' ?>" style="--note-accent: <?= e($noteCategory['color'] ?? '#8B7EC8') ?>">
                        <div class="note-card-top">
                            <span class="note-category">
                                <?php if ($noteCategory): ?><i class="cat-dot" style="background: <?= e($noteCategory['color']) ?>"></i><?php endif; ?>
                                <?= e($noteCategory['name'] ?? 'Uncategorized') ?>
                            </span>
                            <div class="note-card-tools">
                                <form method="post" action="<?= url('actions/note-actions.php') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="pin">
                                    <input type="hidden" name="note_id" value="<?= (int) $note['id'] ?>">
                                    <?php if ($categoryFilter): ?><input type="hidden" name="category" value="<?= $categoryFilter ?>"><?php endif; ?>
                                    <button type="submit" class="icon-btn-sm <?= $note['is_pinned'] ? 'is-active' : '' ?>" aria-label="<?= $note['is_pinned'] ? 'Unpin note' : 'Pin note' ?>"><i class="bi <?= $note['is_pinned'] ? 'bi-pin-angle-fill' : 'bi-pin-angle' ?>"></i></button>
                                </form>
                            </div>
                        </div>
                        <a class="note-card-body" href="<?= url('pages/notes.php?edit=' . (int) $note['id']) ?>">
                            <h2><?= e($note['title']) ?></h2>
                            <p><?= $excerpt !== '' ? e($excerpt) . (mb_strlen($plain) > 190 ? '…' : '') : 'No content yet. Open to start writing.' ?></p>
                        </a>
                        <?php if ($note['tags']): ?>
                            <div class="note-tags">
                                <?php foreach (array_slice(explode(',', $note['tags']), 0, 4) as $tag): ?>
                                    <span class="tag-chip">#<?= e(trim($tag)) ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <div class="note-card-footer">
                            <span class="note-updated"><i class="bi bi-clock"></i> <?= e(time_ago($note['updated_at'])) ?></span>
                            <div class="note-card-actions">
                                <a class="icon-btn-sm" href="<?= url('pages/notes.php?edit=' . (int) $note['id']) ?>" aria-label="Edit note"><i class="bi bi-pencil"></i></a>
                                <form method="post" action="<?= url('actions/note-actions.php') ?>" data-confirm="Delete this note permanently?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="note_id" value="<?= (int) $note['id'] ?>">
                                    <button type="submit" class="icon-btn-sm danger" aria-label="Delete note"><i class="bi bi-trash3"></i></button>
                                </form>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="surface-card">
                <div class="empty-state">
                    <span class="empty-icon"><i class="bi bi-journal-plus"></i></span>
                    <h3><?= $search ? 'No notes match your search' : 'A blank page, ready for you' ?></h3>
                    <p><?= $search ? 'Try a different word or clear the search.' : 'Start with a class note, a reviewer, or a thought you want to keep.' ?></p>
                    <?php if ($search): ?>
                        <a href="<?= url('pages/notes.php') ?>" class="btn btn-soft">Clear search</a>
                    <?php else: ?>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#noteModal" data-note-new><i class="bi bi-plus-lg"></i> Create your first note</button>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Note editor modal -->
<div class="modal fade" id="noteModal" tabindex="-1" aria-labelledby="noteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content app-modal note-modal">
            <div class="modal-header">
                <div>
                    <span class="section-kicker"><?= $isEditing ? 'Editing note' : 'New note' ?></span>
                    <h2 class="modal-title" id="noteModalLabel"><?= $isEditing ? 'Refine your note' : 'Capture a thought' ?></h2>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="<?= url('actions/note-actions.php') ?>" data-note-form>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $isEditing ? 'update' : 'create' ?>">
                <?php if ($isEditing): ?><input type="hidden" name="note_id" value="<?= (int) $editNote['id'] ?>"><?php endif; ?>
                <div class="modal-body">
                    <div class="note-editor-top">
                        <div class="form-group flex-grow-1">
                            <label class="form-label" for="noteTitle">Title</label>
                            <input type="text" class="form-control note-title-input" id="noteTitle" name="title" value="<?= e($editorTitle) ?>" maxlength="190" placeholder="Give this note a clear title" required>
                        </div>
                        <div class="form-group note-category-select">
                            <label class="form-label" for="noteCategory">Category</label>
                            <select class="form-select" id="noteCategory" name="category_id">
                                <option value="">Uncategorized</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= (int) $cat['id'] ?>" <?= $editorCategory === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="editor-shell">
                        <div class="editor-toolbar" role="toolbar" aria-label="Note formatting">
                            <button type="button" data-editor-command="bold" title="Bold" aria-label="Bold"><i class="bi bi-type-bold"></i></button>
                            <button type="button" data-editor-command="italic" title="Italic" aria-label="Italic"><i class="bi bi-type-italic"></i></button>
                            <button type="button" data-editor-command="underline" title="Underline" aria-label="Underline"><i class="bi bi-type-underline"></i></button>
                            <span class="editor-divider"></span>
                            <button type="button" data-editor-block="h2" title="Heading" aria-label="Heading">H</button>
                            <button type="button" data-editor-block="h3" title="Subheading" aria-label="Subheading">H<small>2</small></button>
                            <button type="button" data-editor-command="insertUnorderedList" title="Bullet list" aria-label="Bullet list"><i class="bi bi-list-ul"></i></button>
                            <button type="button" data-editor-command="insertOrderedList" title="Numbered list" aria-label="Numbered list"><i class="bi bi-list-ol"></i></button>
                            <span class="editor-divider"></span>
                            <button type="button" data-editor-block="blockquote" title="Quote" aria-label="Quote"><i class="bi bi-quote"></i></button>
                            <button type="button" data-editor-clear title="Clear formatting" aria-label="Clear formatting"><i class="bi bi-eraser"></i></button>
                        </div>
                        <div class="note-editor" id="noteEditor" contenteditable="true" data-note-editor data-placeholder="Start writing here… use the toolbar to add headings, lists, and emphasis."></div>
                        <textarea name="content" id="noteContent" hidden data-note-content><?= e($editorContent) ?></textarea>
                    </div>

                    <div class="note-editor-bottom">
                        <div class="form-group flex-grow-1">
                            <label class="form-label" for="noteTags">Tags <span>(comma separated)</span></label>
                            <div class="input-icon-wrap compact-input">
                                <i class="bi bi-tags"></i>
                                <input type="text" class="form-control" id="noteTags" name="tags" value="<?= e($editorTags) ?>" maxlength="255" placeholder="midterm, chapter 4, formulas">
                            </div>
                        </div>
                        <label class="form-check app-check pin-check">
                            <input class="form-check-input" type="checkbox" name="is_pinned" value="1" <?= $editorPinned ? 'checked' : '' ?>>
                            <span class="form-check-label"><i class="bi bi-pin-angle"></i> Pin to top</span>
                        </label>
                    </div>
                </div>
                <div class="modal-footer app-modal-footer">
                    <button type="button" class="btn btn-quiet" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check2"></i> <?= $isEditing ? 'Save changes' : 'Save note' ?></button>
                    <?php if ($isEditing): ?>
                        <button type="submit" form="noteDeleteForm" class="btn btn-danger-soft ms-auto"><i class="bi bi-trash3"></i> Delete note</button>
                    <?php endif; ?>
                </div>
            </form>
            <?php if ($isEditing): ?>
                <form method="post" action="<?= url('actions/note-actions.php') ?>" id="noteDeleteForm" data-confirm="Delete this note permanently?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="note_id" value="<?= (int) $editNote['id'] ?>">
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Category modal -->
<div class="modal fade" id="categoryModal" tabindex="-1" aria-labelledby="categoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content app-modal">
            <div class="modal-header">
                <div>
                    <span class="section-kicker">Organization</span>
                    <h2 class="modal-title" id="categoryModalLabel">Add a category</h2>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="<?= url('actions/note-actions.php') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_category">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label" for="categoryName">Category name</label>
                        <input type="text" class="form-control" id="categoryName" name="name" maxlength="80" placeholder="e.g. Thesis Sources" required>
                    </div>
                    <div class="form-group mb-0">
                        <label class="form-label" for="categoryColor">Color</label>
                        <div class="color-input-wrap">
                            <input type="color" class="form-control form-control-color" id="categoryColor" name="color" value="#8B7EC8">
                            <span class="color-help">A soft color helps you spot the category at a glance.</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer app-modal-footer">
                    <button type="button" class="btn btn-quiet" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-folder-plus"></i> Add category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
window.STUDYSPACE_NOTES = { open: <?= $modalOpen ? 'true' : 'false' ?> };
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
