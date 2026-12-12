<?php
require_once __DIR__ . '/../includes/app.php';
$user = require_login($pdo);
$settings = get_user_settings($pdo, (int) $user['id']);

$activePage = 'methods';
$pageTitle = 'Study Methods';

$search = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');

$sql = 'SELECT * FROM study_methods WHERE 1=1';
$params = [];
if ($search !== '') {
    $sql .= ' AND (name LIKE ? OR summary LIKE ? OR category LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($category !== '') {
    $sql .= ' AND category = ?';
    $params[] = $category;
}
$sql .= ' ORDER BY sort_order, name';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$methods = $stmt->fetchAll();

$categories = $pdo->query('SELECT DISTINCT category FROM study_methods ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);
$methodCount = (int) $pdo->query('SELECT COUNT(*) FROM study_methods')->fetchColumn();

$sessionCountStmt = $pdo->prepare("SELECT COUNT(*) FROM study_sessions WHERE user_id = ? AND status = 'completed'");
$sessionCountStmt->execute([(int) $user['id']]);
$userSessionCount = (int) $sessionCountStmt->fetchColumn();

$usedStmt = $pdo->prepare('SELECT method_id, COUNT(*) AS uses FROM study_sessions WHERE user_id = ? GROUP BY method_id');
$usedStmt->execute([(int) $user['id']]);
$usedMethods = [];
foreach ($usedStmt->fetchAll() as $row) {
    if ($row['method_id']) $usedMethods[(int) $row['method_id']] = (int) $row['uses'];
}

include __DIR__ . '/../includes/header.php';
?>

<section class="page-hero">
    <div class="page-hero-copy">
        <span class="section-kicker"><i class="bi bi-lightbulb"></i> Learn how you learn</span>
        <h1>A method for every kind of study day.</h1>
        <p>Twelve practical techniques for reading, remembering, focusing, and reviewing. Pick one, try it with the built-in timer, and notice what actually works for you.</p>
        <div class="page-hero-meta">
            <span><i class="bi bi-collection"></i> <?= $methodCount ?> methods</span>
            <span><i class="bi bi-stopwatch"></i> Built-in focus timer</span>
            <span><i class="bi bi-check2-circle"></i> <?= $userSessionCount ?> sessions completed</span>
        </div>
    </div>
    <div class="page-hero-art methods-art" aria-hidden="true">
        <span class="art-card art-card-1"><i class="bi bi-brains"></i><em>Active recall</em></span>
        <span class="art-card art-card-2"><i class="bi bi-stopwatch"></i><em>25:00</em></span>
        <span class="art-card art-card-3"><i class="bi bi-diagram-3"></i><em>Mind map</em></span>
        <span class="art-orbit"></span>
    </div>
</section>

<div class="toolbar-row">
    <div class="filter-chips">
        <a href="<?= url('pages/study-methods.php') ?>" class="filter-chip <?= $category === '' && $search === '' ? 'active' : '' ?>">All methods</a>
        <?php foreach ($categories as $cat): ?>
            <a href="<?= url('pages/study-methods.php?category=' . urlencode($cat)) ?>" class="filter-chip <?= $category === $cat ? 'active' : '' ?>"><?= e($cat) ?></a>
        <?php endforeach; ?>
    </div>
    <form method="get" action="<?= url('pages/study-methods.php') ?>" class="inline-search">
        <?php if ($category): ?><input type="hidden" name="category" value="<?= e($category) ?>"><?php endif; ?>
        <i class="bi bi-search"></i>
        <input type="search" name="q" value="<?= e($search) ?>" placeholder="Find a method…">
        <button type="submit">Search</button>
    </form>
</div>

<?php if ($methods): ?>
    <div class="methods-grid">
        <?php foreach ($methods as $method): ?>
            <a class="method-card" href="<?= url('pages/method-details.php?slug=' . urlencode($method['slug'])) ?>" style="--accent: <?= e($method['accent']) ?>">
                <div class="method-card-top">
                    <span class="method-icon"><i class="bi <?= e($method['icon']) ?>"></i></span>
                    <span class="difficulty-pill <?= strtolower($method['difficulty']) ?>"><?= e($method['difficulty']) ?></span>
                </div>
                <span class="method-category"><?= e($method['category']) ?></span>
                <h2><?= e($method['name']) ?></h2>
                <p><?= e($method['summary']) ?></p>
                <div class="method-card-footer">
                    <span class="method-timer"><i class="bi bi-clock"></i> <?= (int) $method['focus_minutes'] ?> min focus</span>
                    <?php if (isset($usedMethods[(int) $method['id']])): ?>
                        <span class="method-used"><i class="bi bi-check2"></i> Used <?= $usedMethods[(int) $method['id']] ?>×</span>
                    <?php else: ?>
                        <span class="method-open">Explore <i class="bi bi-arrow-right"></i></span>
                    <?php endif; ?>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="surface-card">
        <div class="empty-state">
            <span class="empty-icon"><i class="bi bi-search"></i></span>
            <h3>No methods match that search</h3>
            <p>Try a different keyword or browse every method.</p>
            <a href="<?= url('pages/study-methods.php') ?>" class="btn btn-soft">Show all methods</a>
        </div>
    </div>
<?php endif; ?>

<section class="method-note-banner mt-4">
    <span class="banner-icon"><i class="bi bi-stars"></i></span>
    <div>
        <strong>You do not need all twelve.</strong>
        <p>Start with one focus method and one recall method. Consistency with a simple method beats jumping between perfect systems.</p>
    </div>
    <a href="<?= url('pages/timer.php') ?>" class="btn btn-primary">Open study timer <i class="bi bi-arrow-right"></i></a>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
