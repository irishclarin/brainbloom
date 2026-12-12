<?php
/** Auth layout top. Expects $authTitle and $authKicker. */
$settingsTheme = 'light';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($authTitle ?? 'Welcome') ?> · StudySpace</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body class="auth-body">
<div class="auth-shell">
    <aside class="auth-visual">
        <a class="auth-brand" href="<?= url('index.php') ?>">
            <span class="brand-mark"><i class="bi bi-mortarboard-fill"></i></span>
            <span class="brand-name">StudySpace</span>
        </a>

        <div class="auth-visual-copy">
            <span class="auth-kicker">Your academic safe space</span>
            <h1>Study with a little more<br><em>calm and clarity.</em></h1>
            <p>One place for your notes, tasks, exams, and focus sessions. Built for real student life — not perfect productivity.</p>
        </div>

        <div class="auth-float-stack" aria-hidden="true">
            <div class="auth-float auth-float-quote">
                <span class="float-icon"><i class="bi bi-quote"></i></span>
                <div>
                    <strong>One chapter at a time.</strong>
                    <span>One day at a time.</span>
                </div>
            </div>
            <div class="auth-float auth-float-goal">
                <span class="float-icon float-icon-sage"><i class="bi bi-bullseye"></i></span>
                <div class="float-goal-copy">
                    <strong>Today's focus</strong>
                    <span>2h 10m of 3h goal</span>
                    <div class="progress app-progress"><div class="progress-bar" style="width:72%"></div></div>
                </div>
            </div>
            <div class="auth-float auth-float-task">
                <span class="float-check"><i class="bi bi-check-lg"></i></span>
                <div>
                    <strong>Review Chapter 4</strong>
                    <span>Completed · just now</span>
                </div>
            </div>
        </div>

        <div class="auth-visual-footer">
            <span><i class="bi bi-shield-check"></i> Private by design</span>
            <span>© <?= e(date('Y')) ?> StudySpace</span>
        </div>
    </aside>

    <main class="auth-main">
        <div class="auth-card">
            <div class="auth-card-head">
                <span class="auth-kicker"><?= e($authKicker ?? 'Welcome') ?></span>
                <h2><?= e($authTitle ?? 'Welcome') ?></h2>
            </div>
            <?php foreach (get_flashes() as $f): ?>
                <div class="alert alert-<?= e($f['type']) ?> app-alert" role="alert">
                    <i class="bi <?= $f['type'] === 'success' ? 'bi-check-circle' : ($f['type'] === 'danger' ? 'bi-exclamation-circle' : 'bi-info-circle') ?>"></i>
                    <span><?= e($f['message']) ?></span>
                </div>
            <?php endforeach; ?>
