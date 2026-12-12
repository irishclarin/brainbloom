<?php
require_once __DIR__ . '/../includes/app.php';
require_guest($pdo);

$errors = [];
$values = [
    'full_name' => trim($_POST['full_name'] ?? ''),
    'username' => trim($_POST['username'] ?? ''),
    'email' => trim($_POST['email'] ?? ''),
];

if (is_post()) {
    if (!verify_csrf()) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        if (mb_strlen($values['full_name']) < 2 || mb_strlen($values['full_name']) > 120) {
            $errors[] = 'Enter your full name (2 to 120 characters).';
        }
        if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $values['username'])) {
            $errors[] = 'Username must be 3 to 30 characters using letters, numbers, or underscores.';
        }
        if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($values['email']) > 190) {
            $errors[] = 'Enter a valid email address.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Password must contain at least 8 characters.';
        }
        if ($password !== $confirm) {
            $errors[] = 'The passwords do not match.';
        }

        if (!$errors) {
            $stmt = $pdo->prepare('SELECT username, email FROM users WHERE username = ? OR email = ? LIMIT 1');
            $stmt->execute([$values['username'], $values['email']]);
            if ($existing = $stmt->fetch()) {
                if (strcasecmp($existing['username'], $values['username']) === 0) {
                    $errors[] = 'That username is already taken.';
                } else {
                    $errors[] = 'An account with that email already exists.';
                }
            }
        }

        if (!$errors) {
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare('INSERT INTO users (full_name, username, email, password_hash, bio) VALUES (?, ?, ?, ?, ?)');
                $stmt->execute([
                    $values['full_name'],
                    $values['username'],
                    $values['email'],
                    password_hash($password, PASSWORD_DEFAULT),
                    'Ready to make studying a little calmer.',
                ]);
                $userId = (int) $pdo->lastInsertId();

                $pdo->prepare('INSERT INTO user_settings (user_id) VALUES (?)')->execute([$userId]);

                $categories = [
                    ['Class Notes', '#8B7EC8'],
                    ['Board Exam Review', '#7EA2C9'],
                    ['Personal Notes', '#E8B08A'],
                    ['Research', '#7FA88F'],
                    ['Assignments', '#D49AA8'],
                    ['Important Reminders', '#C9A24D'],
                ];
                $catStmt = $pdo->prepare('INSERT INTO note_categories (user_id, name, color) VALUES (?, ?, ?)');
                foreach ($categories as $category) {
                    $catStmt->execute([$userId, $category[0], $category[1]]);
                }

                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errors[] = 'We could not create your account. Please try again.';
            }

            if (!$errors) {
                redirect('auth/login.php?registered=1');
            }
        }
    }
}

$authTitle = 'Create your space';
$authKicker = 'Start fresh';
include __DIR__ . '/../includes/auth-top.php';
?>
<?php if ($errors): ?>
    <div class="alert alert-danger app-alert" role="alert">
        <i class="bi bi-exclamation-circle"></i>
        <span><?= e(implode(' ', $errors)) ?></span>
    </div>
<?php endif; ?>

<form method="post" action="<?= url('auth/register.php') ?>" class="auth-form" novalidate>
    <?= csrf_field() ?>
    <div class="form-group">
        <label for="full_name" class="form-label">Full name</label>
        <div class="input-icon-wrap">
            <i class="bi bi-person-vcard"></i>
            <input type="text" class="form-control" id="full_name" name="full_name" value="<?= e($values['full_name']) ?>" placeholder="Alex Morgan" autocomplete="name" maxlength="120" required autofocus>
        </div>
    </div>

    <div class="auth-grid-2">
        <div class="form-group">
            <label for="username" class="form-label">Username</label>
            <div class="input-icon-wrap">
                <i class="bi bi-at"></i>
                <input type="text" class="form-control" id="username" name="username" value="<?= e($values['username']) ?>" placeholder="alex" autocomplete="username" maxlength="30" required>
            </div>
        </div>
        <div class="form-group">
            <label for="email" class="form-label">Email</label>
            <div class="input-icon-wrap">
                <i class="bi bi-envelope"></i>
                <input type="email" class="form-control" id="email" name="email" value="<?= e($values['email']) ?>" placeholder="you@example.com" autocomplete="email" maxlength="190" required>
            </div>
        </div>
    </div>

    <div class="auth-grid-2">
        <div class="form-group">
            <label for="password" class="form-label">Password</label>
            <div class="input-icon-wrap">
                <i class="bi bi-lock"></i>
                <input type="password" class="form-control" id="password" name="password" placeholder="8+ characters" autocomplete="new-password" minlength="8" required>
                <button type="button" class="password-toggle" data-password-toggle="password" aria-label="Show password"><i class="bi bi-eye"></i></button>
            </div>
        </div>
        <div class="form-group">
            <label for="confirm_password" class="form-label">Confirm password</label>
            <div class="input-icon-wrap">
                <i class="bi bi-shield-lock"></i>
                <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Repeat password" autocomplete="new-password" required>
                <button type="button" class="password-toggle" data-password-toggle="confirm_password" aria-label="Show password"><i class="bi bi-eye"></i></button>
            </div>
        </div>
    </div>

    <p class="auth-terms">By creating an account you agree to keep this space kind, private, and focused on your own learning.</p>

    <button type="submit" class="btn btn-primary btn-lg w-100 auth-submit">
        Create account <i class="bi bi-arrow-right"></i>
    </button>
</form>

<div class="auth-switch">
    Already have an account? <a href="<?= url('auth/login.php') ?>">Sign in</a>
</div>
<?php include __DIR__ . '/../includes/auth-bottom.php'; ?>
