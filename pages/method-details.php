<?php
require_once __DIR__ . '/../includes/app.php';
$user = require_login($pdo);
$settings = get_user_settings($pdo, (int) $user['id']);

$slug = trim($_GET['slug'] ?? '');
$stmt = $pdo->prepare('SELECT * FROM study_methods WHERE slug = ? LIMIT 1');
$stmt->execute([$slug]);
$method = $stmt->fetch();

if (!$method) {
    flash('danger', 'That study method could not be found.');
    redirect('pages/study-methods.php');
}

$activePage = 'methods';
$pageTitle = $method['name'];

$toList = function (string $text): array {
    return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $text))));
};
$steps = $toList($method['steps']);
$features = $toList($method['features']);
$benefits = $toList($method['benefits']);
$bestFor = $toList($method['best_for']);
$tips = $toList($method['tips']);

$sessionStmt = $pdo->prepare("SELECT COUNT(*), COALESCE(SUM(duration_minutes), 0) FROM study_sessions WHERE user_id = ? AND method_id = ? AND status = 'completed'");
$sessionStmt->execute([(int) $user['id'], (int) $method['id']]);
$methodStats = $sessionStmt->fetch(PDO::FETCH_NUM);
$methodSessions = (int) ($methodStats[0] ?? 0);
$methodMinutes = (int) ($methodStats[1] ?? 0);

$timerMethodId = (int) $method['id'];
$timerMethodName = $method['name'];
$timerFocus = (int) $method['focus_minutes'];
$timerShort = (int) $method['break_minutes'];
$timerLong = (int) $settings['long_break'];
$timerTitle = 'Try ' . $method['name'];
$extraScripts = '<script src="' . url('assets/js/timer.js') . '"></script>';

include __DIR__ . '/../includes/header.php';
?>

<a class="back-link" href="<?= url('pages/study-methods.php') ?>"><i class="bi bi-arrow-left"></i> All study methods</a>

<section class="method-detail-hero" style="--accent: <?= e($method['accent']) ?>">
    <div class="method-detail-icon"><i class="bi <?= e($method['icon']) ?>"></i></div>
    <div class="method-detail-copy">
        <div class="method-detail-tags">
            <span class="method-category"><?= e($method['category']) ?></span>
            <span class="dot-sep">·</span>
            <span class="difficulty-pill <?= strtolower($method['difficulty']) ?>"><?= e($method['difficulty']) ?></span>
            <span class="dot-sep">·</span>
            <span><?= (int) $method['focus_minutes'] ?> min default focus</span>
        </div>
        <h1><?= e($method['name']) ?></h1>
        <p><?= e($method['summary']) ?></p>
        <div class="method-detail-actions">
            <a href="#try-method" class="btn btn-primary"><i class="bi bi-play-fill"></i> Try this method</a>
            <span class="method-stat-chip"><i class="bi bi-journal-check"></i> <?= $methodSessions ?> session<?= $methodSessions === 1 ? '' : 's' ?> · <?= e(format_minutes($methodMinutes)) ?></span>
        </div>
    </div>
</section>

<div class="detail-layout">
    <div class="detail-main">
        <section class="surface-card detail-section">
            <span class="section-kicker">Overview</span>
            <h2>What it is</h2>
            <p class="lead-copy"><?= e($method['overview']) ?></p>
            <h2>How it works</h2>
            <p><?= e($method['how_it_works']) ?></p>
        </section>

        <section class="surface-card detail-section">
            <span class="section-kicker">Step by step</span>
            <h2>How to use it today</h2>
            <ol class="step-list">
                <?php foreach ($steps as $index => $step): ?>
                    <li>
                        <span class="step-number"><?= $index + 1 ?></span>
                        <span><?= e($step) ?></span>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>

        <div class="row g-4">
            <div class="col-md-6">
                <section class="surface-card detail-section h-100">
                    <span class="section-kicker">Key features</span>
                    <h2>What makes it work</h2>
                    <ul class="check-list">
                        <?php foreach ($features as $item): ?>
                            <li><i class="bi bi-check2"></i> <?= e($item) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            </div>
            <div class="col-md-6">
                <section class="surface-card detail-section h-100">
                    <span class="section-kicker">Benefits</span>
                    <h2>Why students use it</h2>
                    <ul class="check-list">
                        <?php foreach ($benefits as $item): ?>
                            <li><i class="bi bi-stars"></i> <?= e($item) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            </div>
        </div>

        <section class="surface-card detail-section">
            <span class="section-kicker">Best situations</span>
            <h2>When to reach for this method</h2>
            <div class="use-case-grid">
                <?php foreach ($bestFor as $item): ?>
                    <div class="use-case"><i class="bi bi-arrow-up-right"></i><span><?= e($item) ?></span></div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="surface-card detail-section example-section">
            <span class="section-kicker">A real example</span>
            <h2>How a student might apply it</h2>
            <p><?= e($method['example']) ?></p>
        </section>

        <section class="surface-card detail-section">
            <span class="section-kicker">Study smarter</span>
            <h2>Tips for making it stick</h2>
            <ul class="tip-list">
                <?php foreach ($tips as $tip): ?>
                    <li><span class="tip-dot"></span><?= e($tip) ?></li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>

    <aside class="detail-aside">
        <div class="surface-card aside-sticky">
            <span class="section-kicker">At a glance</span>
            <h3 class="aside-title"><?= e($method['name']) ?></h3>
            <dl class="aside-facts">
                <div><dt>Category</dt><dd><?= e($method['category']) ?></dd></div>
                <div><dt>Difficulty</dt><dd><?= e($method['difficulty']) ?></dd></div>
                <div><dt>Default focus</dt><dd><?= (int) $method['focus_minutes'] ?> minutes</dd></div>
                <div><dt>Your sessions</dt><dd><?= $methodSessions ?></dd></div>
                <div><dt>Your focus time</dt><dd><?= e(format_minutes($methodMinutes)) ?></dd></div>
            </dl>
            <a href="#try-method" class="btn btn-primary w-100"><i class="bi bi-play-fill"></i> Start this method</a>
            <a href="<?= url('pages/timer.php?method=' . urlencode($method['slug'])) ?>" class="btn btn-soft w-100 mt-2">Open full timer</a>
        </div>
    </aside>
</div>

<div class="timer-anchor" id="try-method">
    <?php include __DIR__ . '/../includes/timer-widget.php'; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
