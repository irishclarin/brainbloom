<?php
/**
 * StudySpace — application configuration
 */

define('APP_NAME', 'StudySpace');
define('APP_TAGLINE', 'Your calm space to study smarter.');

// Adjust to your own timezone if needed.
date_default_timezone_set(getenv('STUDYSPACE_TIMEZONE') ?: 'Asia/Manila');

define('APP_ROOT', dirname(__DIR__));

// Work out the URL path the app is served from (e.g. /studyspace).
$docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : '';
$appRoot = realpath(APP_ROOT);
$basePath = '';
if ($docRoot && $appRoot && strpos(str_replace('\\', '/', $appRoot), str_replace('\\', '/', $docRoot)) === 0) {
    $basePath = substr(str_replace('\\', '/', $appRoot), strlen(str_replace('\\', '/', $docRoot)));
}
define('BASE_URL', rtrim(str_replace('\\', '/', $basePath), '/'));
define('UPLOAD_DIR', APP_ROOT . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads');
define('UPLOAD_URL', 'assets/uploads');

define('APP_DEBUG', true);

if (APP_DEBUG) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(0);
}

// Sessions should be secure-ish even on localhost.
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_httponly', '1');
