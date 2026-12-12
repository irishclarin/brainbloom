<?php
/**
 * StudySpace — authentication & session handling
 */

if (session_status() === PHP_SESSION_NONE) {
    session_name('studyspace_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

const REMEMBER_COOKIE = 'studyspace_remember';
const REMEMBER_DAYS = 30;

/** Load the signed-in user, trying the remember-me cookie if needed. */
function current_user(PDO $pdo): ?array
{
    static $loaded = false;
    static $user = null;

    if ($loaded) {
        return $user;
    }
    $loaded = true;

    if (!empty($_SESSION['user_id'])) {
        // Idle timeout: 24 hours.
        if (!empty($_SESSION['last_activity']) && time() - (int) $_SESSION['last_activity'] > 86400) {
            logout_user($pdo);
            return $user = null;
        }
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;
        if ($user) {
            $_SESSION['last_activity'] = time();
            return $user;
        }
        logout_user($pdo);
        return $user = null;
    }

    if (!empty($_COOKIE[REMEMBER_COOKIE])) {
        $parts = explode(':', (string) $_COOKIE[REMEMBER_COOKIE], 2);
        if (count($parts) === 2 && ctype_digit($parts[0])) {
            $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([(int) $parts[0]]);
            $candidate = $stmt->fetch();
            if ($candidate
                && !empty($candidate['remember_token'])
                && !empty($candidate['remember_expires'])
                && strtotime($candidate['remember_expires']) > time()
                && hash_equals($candidate['remember_token'], hash('sha256', $parts[1]))
            ) {
                login_user($pdo, $candidate, false);
                $user = $candidate;
                return $user;
            }
        }
        clear_remember_cookie($pdo);
    }

    return $user = null;
}

function is_logged_in(PDO $pdo): bool
{
    return current_user($pdo) !== null;
}

/** Require login for a page and return the user row. */
function require_login(PDO $pdo): array
{
    $user = current_user($pdo);
    if (!$user) {
        flash('info', 'Please sign in to continue.');
        redirect('auth/login.php');
    }
    return $user;
}

/** Redirect signed-in users away from auth pages. */
function require_guest(PDO $pdo): void
{
    if (current_user($pdo)) {
        redirect('pages/home.php');
    }
}

function login_user(PDO $pdo, array $user, bool $remember = false): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['last_activity'] = time();
    $_SESSION['login_time'] = time();

    $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([(int) $user['id']]);

    if ($remember) {
        $raw = bin2hex(random_bytes(32));
        $hash = hash('sha256', $raw);
        $expires = date('Y-m-d H:i:s', time() + REMEMBER_DAYS * 86400);
        $pdo->prepare('UPDATE users SET remember_token = ?, remember_expires = ? WHERE id = ?')
            ->execute([$hash, $expires, (int) $user['id']]);
        setcookie(REMEMBER_COOKIE, $user['id'] . ':' . $raw, [
            'expires'  => time() + REMEMBER_DAYS * 86400,
            'path'     => '/',
            'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    } else {
        clear_remember_cookie($pdo, (int) $user['id']);
    }
}

function clear_remember_cookie(PDO $pdo, ?int $userId = null): void
{
    if (isset($_COOKIE[REMEMBER_COOKIE])) {
        setcookie(REMEMBER_COOKIE, '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        unset($_COOKIE[REMEMBER_COOKIE]);
    }
    if ($userId) {
        $pdo->prepare('UPDATE users SET remember_token = NULL, remember_expires = NULL WHERE id = ?')
            ->execute([$userId]);
    }
}

function logout_user(PDO $pdo): void
{
    $userId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    clear_remember_cookie($pdo, $userId);
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', $params['secure'], $params['httponly']);
    }
    session_destroy();
}
