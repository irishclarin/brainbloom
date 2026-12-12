<?php
/**
 * StudySpace — shared helpers
 */

/** HTML-escape a value for safe output. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build an app URL from a relative path. */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/** Redirect within the application. */
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/** Set a one-time flash message. */
function flash(string $type, string $message): void
{
    $_SESSION['flash_messages'][] = ['type' => $type, 'message' => $message];
}

/** Fetch and clear flash messages. */
function get_flashes(): array
{
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $messages;
}

/** CSRF token for this session. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($token) && $token !== '' && hash_equals(csrf_token(), $token);
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Abort with a friendly message when CSRF validation fails. */
function require_csrf_or_fail(): void
{
    if (!verify_csrf()) {
        http_response_code(419);
        flash('danger', 'Your session expired. Please try again.');
        redirect('pages/home.php');
    }
}

/** Encode a value for a JSON response. */
function json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload);
    exit;
}

/** Format minutes as "2h 15m" or "45m". */
function format_minutes($minutes): string
{
    $minutes = max(0, (int) round((float) $minutes));
    if ($minutes < 60) {
        return $minutes . 'm';
    }
    $hours = intdiv($minutes, 60);
    $rest = $minutes % 60;
    return $rest ? "{$hours}h {$rest}m" : "{$hours}h";
}

/** Format decimal hours from minutes. */
function minutes_to_hours($minutes, int $precision = 1): string
{
    return number_format(((float) $minutes) / 60, $precision);
}

/** Friendly relative date e.g. "Today", "Tomorrow", "Mon, 12 May". */
function friendly_date(?string $date): string
{
    if (!$date) {
        return 'No date';
    }
    $timestamp = strtotime($date);
    if ($timestamp === false) {
        return $date;
    }
    $today = strtotime(date('Y-m-d'));
    $day = strtotime(date('Y-m-d', $timestamp));
    $diff = (int) round(($day - $today) / 86400);
    if ($diff === 0) return 'Today';
    if ($diff === 1) return 'Tomorrow';
    if ($diff === -1) return 'Yesterday';
    if ($diff > 1 && $diff <= 6) return date('l', $timestamp);
    return date('M j, Y', $timestamp);
}

function time_ago(?string $datetime): string
{
    if (!$datetime) return '';
    $timestamp = strtotime($datetime);
    if ($timestamp === false) return '';
    $diff = time() - $timestamp;
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    if ($diff < 604800) return floor($diff / 86400) . 'd ago';
    return date('M j, Y', $timestamp);
}

/** Initials for an avatar fallback. */
function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    $first = mb_substr($parts[0] ?? '', 0, 1);
    $last = count($parts) > 1 ? mb_substr($parts[count($parts) - 1], 0, 1) : '';
    return mb_strtoupper($first . $last) ?: 'S';
}

function avatar_url(?string $avatar): ?string
{
    if (!$avatar) return null;
    return url(UPLOAD_URL . '/' . rawurlencode($avatar));
}

/** Get (and lazily create) the settings row for a user. */
function get_user_settings(PDO $pdo, int $userId): array
{
    static $cache = [];
    if (isset($cache[$userId])) {
        return $cache[$userId];
    }
    $stmt = $pdo->prepare('SELECT * FROM user_settings WHERE user_id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $settings = $stmt->fetch();
    if (!$settings) {
        $pdo->prepare('INSERT IGNORE INTO user_settings (user_id) VALUES (?)')->execute([$userId]);
        $stmt->execute([$userId]);
        $settings = $stmt->fetch();
    }
    $cache[$userId] = $settings ?: [];
    return $cache[$userId];
}

/** Greeting based on the current local time. */
function time_greeting(): string
{
    $hour = (int) date('G');
    if ($hour < 12) return 'Good morning';
    if ($hour < 18) return 'Good afternoon';
    return 'Good evening';
}

/** True if a value was submitted and looks like a date (Y-m-d). */
function valid_date(?string $date): bool
{
    if (!$date) return false;
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    return $dt && $dt->format('Y-m-d') === $date;
}

function valid_time(?string $time): bool
{
    if (!$time) return false;
    return (bool) preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $time);
}

/** Normalise a comma-separated tag string. */
function normalize_tags(string $tags): string
{
    $parts = array_filter(array_map('trim', explode(',', $tags)));
    $parts = array_unique(array_map(function ($tag) {
        return mb_substr(preg_replace('/[^A-Za-z0-9 _\-]/u', '', $tag), 0, 30);
    }, $parts));
    return implode(', ', array_slice(array_values(array_filter($parts)), 0, 10));
}

/** Strip dangerous HTML from rich note content while keeping basic formatting. */
function sanitize_note_html(string $html): string
{
    $allowed = '<p><br><b><strong><i><em><u><ul><ol><li><h1><h2><h3><blockquote><div><span>';
    $clean = strip_tags($html, $allowed);
    // Remove all attributes (including onerror/onclick/style) while keeping tags.
    $clean = preg_replace('/<([a-z][a-z0-9]*)\s[^>]*>/i', '<$1>', $clean);
    $clean = preg_replace('/<\/([a-z][a-z0-9]*)\s*>/i', '</$1>', $clean);
    return trim($clean);
}

/** Retrieve the current streak and longest streak (days with study sessions). */
function study_streaks(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare("SELECT DISTINCT DATE(ended_at) AS d FROM study_sessions
        WHERE user_id = ? AND status = 'completed' AND duration_minutes > 0
        ORDER BY d ASC");
    $stmt->execute([$userId]);
    $dates = array_column($stmt->fetchAll(), 'd');
    if (!$dates) {
        return ['current' => 0, 'longest' => 0];
    }

    $dateSet = array_fill_keys($dates, true);
    $today = date('Y-m-d');
    $cursor = isset($dateSet[$today]) ? $today : date('Y-m-d', strtotime('-1 day'));
    $current = 0;
    while (isset($dateSet[$cursor])) {
        $current++;
        $cursor = date('Y-m-d', strtotime($cursor . ' -1 day'));
    }

    $longest = 0;
    $run = 0;
    $previous = null;
    foreach ($dates as $date) {
        if ($previous !== null && date('Y-m-d', strtotime($previous . ' +1 day')) === $date) {
            $run++;
        } else {
            $run = 1;
        }
        $longest = max($longest, $run);
        $previous = $date;
    }

    return ['current' => $current, 'longest' => $longest];
}

/** Insert any due reminders for the user (deduplicated). */
function sync_notifications(PDO $pdo, int $userId, array $settings): void
{
    $items = [];

    if (!empty($settings['notify_exams'])) {
        $stmt = $pdo->prepare("SELECT id, title, event_date,
                DATEDIFF(event_date, CURDATE()) AS days_left
            FROM calendar_events
            WHERE user_id = ? AND category IN ('Examination', 'Quiz')
              AND event_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
            ORDER BY event_date ASC");
        $stmt->execute([$userId]);
        foreach ($stmt->fetchAll() as $event) {
            $days = (int) $event['days_left'];
            $when = $days === 0 ? 'today' : ($days === 1 ? 'tomorrow' : "in {$days} days");
            $items[] = [
                'title' => 'Upcoming ' . ($days <= 1 ? 'exam' : 'exam'),
                'message' => $event['title'] . ' is ' . $when . '. Take a moment to review your plan.',
                'type' => 'exam',
                'link' => 'pages/calendar.php?view=day&date=' . $event['event_date'],
                'dedupe_key' => 'exam-' . $event['id'] . '-' . $event['event_date'],
            ];
        }
    }

    if (!empty($settings['notify_tasks'])) {
        $stmt = $pdo->prepare("SELECT id, title, due_date, DATEDIFF(due_date, CURDATE()) AS days_left
            FROM tasks
            WHERE user_id = ? AND status <> 'Completed'
              AND due_date IS NOT NULL
              AND due_date <= DATE_ADD(CURDATE(), INTERVAL 1 DAY)
            ORDER BY due_date ASC LIMIT 10");
        $stmt->execute([$userId]);
        foreach ($stmt->fetchAll() as $task) {
            $days = (int) $task['days_left'];
            $key = 'task-' . $task['id'] . '-' . $task['due_date'] . '-' . ($days < 0 ? 'overdue' : $days);
            if ($days < 0) {
                $message = $task['title'] . ' is overdue. A small step now can clear it.';
                $title = 'Overdue task';
            } elseif ($days === 0) {
                $message = $task['title'] . ' is due today.';
                $title = 'Task due today';
            } else {
                $message = $task['title'] . ' is due tomorrow.';
                $title = 'Task due soon';
            }
            $items[] = [
                'title' => $title,
                'message' => $message,
                'type' => 'task',
                'link' => 'pages/tasks.php?filter=today',
                'dedupe_key' => $key,
            ];
        }
    }

    if (!empty($settings['notify_sessions'])) {
        $stmt = $pdo->prepare("SELECT id, title, event_date, start_time
            FROM calendar_events
            WHERE user_id = ? AND category = 'Study Session'
              AND event_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 1 DAY)
            ORDER BY event_date, start_time");
        $stmt->execute([$userId]);
        foreach ($stmt->fetchAll() as $event) {
            $time = $event['start_time'] ? ' at ' . date('g:i A', strtotime($event['start_time'])) : '';
            $items[] = [
                'title' => 'Study session planned',
                'message' => $event['title'] . ' is scheduled ' . ($event['event_date'] === date('Y-m-d') ? 'today' : 'tomorrow') . $time . '.',
                'type' => 'session',
                'link' => 'pages/timer.php?method=pomodoro-technique',
                'dedupe_key' => 'study-' . $event['id'] . '-' . $event['event_date'],
            ];
        }
    }

    if (!$items) {
        return;
    }

    $insert = $pdo->prepare('INSERT IGNORE INTO notifications
        (user_id, title, message, type, link, dedupe_key)
        VALUES (?, ?, ?, ?, ?, ?)');
    foreach ($items as $item) {
        $insert->execute([
            $userId, $item['title'], $item['message'], $item['type'],
            $item['link'], $item['dedupe_key'],
        ]);
    }

    // Keep the inbox tidy.
    $pdo->prepare("DELETE FROM notifications WHERE user_id = ?
        AND ((is_read = 1 AND created_at < DATE_SUB(NOW(), INTERVAL 45 DAY))
          OR created_at < DATE_SUB(NOW(), INTERVAL 120 DAY))")->execute([$userId]);
}

/** Fetch a random quote, optionally within an audience. */
function random_quote(PDO $pdo, ?string $audience = null): array
{
    if ($audience) {
        $stmt = $pdo->prepare('SELECT * FROM quotes WHERE audience = ? ORDER BY RAND() LIMIT 1');
        $stmt->execute([$audience]);
        $quote = $stmt->fetch();
        if ($quote) return $quote;
    }
    $quote = $pdo->query('SELECT * FROM quotes ORDER BY RAND() LIMIT 1')->fetch();
    return $quote ?: [
        'quote' => 'Small progress is still progress.',
        'author' => 'Unknown',
        'audience' => 'All',
    ];
}

/** Days left until a date (negative when past). */
function days_until(?string $date): ?int
{
    if (!$date) return null;
    $target = strtotime($date . ' 00:00:00');
    $today = strtotime(date('Y-m-d'));
    return (int) floor(($target - $today) / 86400);
}

/** Return a human countdown for an exam/deadline. */
function countdown_label(?string $date): string
{
    $days = days_until($date);
    if ($days === null) return '';
    if ($days < 0) return abs($days) . 'd ago';
    if ($days === 0) return 'Today';
    if ($days === 1) return 'Tomorrow';
    return 'In ' . $days . ' days';
}
