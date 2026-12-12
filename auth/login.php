<?php
require_once __DIR__ . '/../includes/app.php';
require_guest($pdo);

$errors = [];
$values = ['identifier' => trim($_POST['identifier'] ?? '')];
$notice = isset($_GET['logged_out']) ? 'You have been signed out. See you soon.' : '';
$registered = isset($_GET['registered']) ? 'Your account is ready. Sign in to begin.' : '';

if (is_post()) {
    if (!verify_csrf()) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        $attempts = $_SESSION['login_attempts'] ?? ['count' => 0, 'last' => 0];
        if (time() - (int) $attempts['last'] > 60) {
            $attempts = ['count' => 0, 'last' => 0];
        }
        if ((int) $attempts['count'] >= 5) {
            $errors[] = 'Too many sign-in attempts. Please wait a minute and try again.';
        } else {
            $identifier = $values['identifier'];
            $password = (string) ($_POST['password'] ?? '');
            $remember = !empty($_POST['remember']);

            if ($identifier === '' || $password === '') {
                $errors[] = 'Enter your email or username and your password.';
            } else {
                $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? OR username = ? LIMIT 1');
                $stmt->execute([$identifier, $identifier]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password_hash'])) {
                    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                            ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
                    }
                    unset($_SESSION['login_attempts']);
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    login_user($pdo, $user, $remember);
                    flash('success', 'Welcome back, ' . explode(' ', $user['full_name'])[0] . '.');
                    redirect('pages/home.php');
                }

                $attempts['count'] = (int) $attempts['count'] + 1;
                $attempts['last'] = time();
                $_SESSION['login_attempts'] = $attempts;
                $errors[] = 'That email/username and password combination was not found.';
            }
        }
    }
}

$authTitle = 'Welcome back';
$authKicker = 'Good to see you';
include __DIR__ . '/../includes/auth-top.php';
?>
<?php if ($notice): ?>
    <div class="alert alert-success app-alert" role="alert"><i class="bi bi-check-circle"></i><span><?= e($notice) ?></span></div>
<?php endif; ?>
<?php if ($registered): ?>
    <div class="alert alert-success app-alert" role="alert"><i class="bi bi-check-circle"></i><span><?= e($registered) ?></span></div>
<?php endif; ?>
<?php if ($errors): ?>
    <div class="alert alert-danger app-alert" role="alert">
        <i class="bi bi-exclamation-circle"></i>
        <span><?= e(implode(' ', $errors)) ?></span>
    </div>
<?php endif; ?>

<form method="post" action="<?= url('auth/login.php') ?>" class="auth-form" novalidate>
    <?= csrf_field() ?>
    <div class="form-group">
        <label for="identifier" class="form-label">Email or username</label>
        <div class="input-icon-wrap">
            <i class="bi bi-person"></i>
            <input type="text" class="form-control" id="identifier" name="identifier" value="<?= e($values['identifier']) ?>" placeholder="you@example.com" autocomplete="username" autofocus required>
        </div>
    </div>

    <div class="form-group">
        <div class="d-flex justify-content-between align-items-center">
            <label for="password" class="form-label">Password</label>
            <span class="form-hint">At least 8 characters</span>
        </div>
        <div class="input-icon-wrap">
            <i class="bi bi-lock"></i>
            <input type="password" class="form-control" id="password" name="password" placeholder="Your password" autocomplete="current-password" required>
            <button type="button" class="password-toggle" data-password-toggle="password" aria-label="Show password"><i class="bi bi-eye"></i></button>
        </div>
    </div>

    <div class="auth-form-row">
        <label class="form-check app-check">
            <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1">
            <span class="form-check-label">Remember me for 30 days</span>
        </label>
    </div>

    <button type="submit" class="btn btn-primary btn-lg w-100 auth-submit">
        Sign in <i class="bi bi-arrow-right"></i>
    </button>
</form>

<div class="auth-switch">
    New to StudySpace? <a href="<?= url('auth/register.php') ?>">Create your account</a>
</div>

<div class="demo-account">
    <div class="demo-account-head">
        <span class="demo-badge"><i class="bi bi-stars"></i> Demo account</span>
        <span>Explore with sample data</span>
    </div>
    <code>demo@studyspace.local</code>
    <code>StudySpace123!</code>
</div>
<?php include __DIR__ . '/../includes/auth-bottom.php'; ?>
