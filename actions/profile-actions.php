<?php
require_once __DIR__ . '/../includes/app.php';
$user = require_login($pdo);
$userId = (int) $user['id'];

if (!is_post() || !verify_csrf()) {
    flash('danger', 'Your session expired. Please try again.');
    redirect('pages/profile.php');
}

$action = $_POST['action'] ?? '';

if ($action === 'update_profile') {
    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $bio = trim($_POST['bio'] ?? '');

    if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 120) {
        flash('danger', 'Your full name should be 2 to 120 characters.');
        redirect('pages/profile.php');
    }
    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
        flash('danger', 'Username must be 3 to 30 characters using letters, numbers, or underscores.');
        redirect('pages/profile.php');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('danger', 'Enter a valid email address.');
        redirect('pages/profile.php');
    }
    $bio = $bio === '' ? null : mb_substr($bio, 0, 1000);

    $stmt = $pdo->prepare('SELECT id, username, email FROM users WHERE (username = ? OR email = ?) AND id <> ? LIMIT 1');
    $stmt->execute([$username, $email, $userId]);
    if ($existing = $stmt->fetch()) {
        if (strcasecmp($existing['username'], $username) === 0) {
            flash('danger', 'That username is already taken.');
        } else {
            flash('danger', 'That email is already used by another account.');
        }
        redirect('pages/profile.php');
    }

    $stmt = $pdo->prepare('UPDATE users SET full_name = ?, username = ?, email = ?, bio = ? WHERE id = ?');
    $stmt->execute([$fullName, $username, $email, $bio, $userId]);
    flash('success', 'Profile updated.');
    redirect('pages/profile.php');
}

if ($action === 'upload_avatar') {
    if (empty($_FILES['avatar']) || ($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        flash('danger', 'Choose an image to upload.');
        redirect('pages/profile.php');
    }
    $file = $_FILES['avatar'];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        flash('danger', 'The upload did not complete. Please try a smaller image.');
        redirect('pages/profile.php');
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        flash('danger', 'Please use an image smaller than 2 MB.');
        redirect('pages/profile.php');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    if (!isset($allowed[$mime])) {
        flash('danger', 'Use a JPG, PNG, WEBP, or GIF image.');
        redirect('pages/profile.php');
    }

    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0775, true) && !is_dir(UPLOAD_DIR)) {
        flash('danger', 'The upload folder is not writable.');
        redirect('pages/profile.php');
    }

    $filename = 'avatar-' . $userId . '-' . bin2hex(random_bytes(6)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . DIRECTORY_SEPARATOR . $filename)) {
        flash('danger', 'We could not save the image.');
        redirect('pages/profile.php');
    }

    // Remove the previous avatar if it lives in our upload folder.
    $oldStmt = $pdo->prepare('SELECT avatar FROM users WHERE id = ?');
    $oldStmt->execute([$userId]);
    $old = $oldStmt->fetchColumn();
    if ($old && is_file(UPLOAD_DIR . DIRECTORY_SEPARATOR . basename($old))) {
        @unlink(UPLOAD_DIR . DIRECTORY_SEPARATOR . basename($old));
    }

    $pdo->prepare('UPDATE users SET avatar = ? WHERE id = ?')->execute([$filename, $userId]);
    flash('success', 'Profile picture updated.');
    redirect('pages/profile.php');
}

if ($action === 'remove_avatar') {
    $oldStmt = $pdo->prepare('SELECT avatar FROM users WHERE id = ?');
    $oldStmt->execute([$userId]);
    $old = $oldStmt->fetchColumn();
    if ($old && is_file(UPLOAD_DIR . DIRECTORY_SEPARATOR . basename($old))) {
        @unlink(UPLOAD_DIR . DIRECTORY_SEPARATOR . basename($old));
    }
    $pdo->prepare('UPDATE users SET avatar = NULL WHERE id = ?')->execute([$userId]);
    flash('success', 'Profile picture removed.');
    redirect('pages/profile.php');
}

if ($action === 'change_password') {
    $current = (string) ($_POST['current_password'] ?? '');
    $new = (string) ($_POST['new_password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');
    $returnTo = ($_POST['return_to'] ?? '') === 'settings' ? 'pages/settings.php' : 'pages/profile.php';

    if (!password_verify($current, $user['password_hash'])) {
        flash('danger', 'Your current password is incorrect.');
        redirect($returnTo);
    }
    if (strlen($new) < 8) {
        flash('danger', 'Your new password must contain at least 8 characters.');
        redirect($returnTo);
    }
    if ($new !== $confirm) {
        flash('danger', 'The new passwords do not match.');
        redirect($returnTo);
    }
    if ($new === $current) {
        flash('danger', 'Choose a password different from your current one.');
        redirect($returnTo);
    }

    $pdo->prepare('UPDATE users SET password_hash = ?, remember_token = NULL, remember_expires = NULL WHERE id = ?')
        ->execute([password_hash($new, PASSWORD_DEFAULT), $userId]);
    flash('success', 'Password changed successfully.');
    redirect($returnTo);
}

flash('danger', 'Unknown profile action.');
redirect('pages/profile.php');
