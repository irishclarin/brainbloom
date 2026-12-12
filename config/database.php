<?php
/**
 * StudySpace — PDO database connection
 *
 * By default this connects to the standard XAMPP MySQL account:
 *     host: 127.0.0.1
 *     user: root
 *     pass: (empty)
 *     db:   studyspace_db
 *
 * You can override any value with environment variables, e.g.
 * STUDYSPACE_DB_PASS=secret.
 */

$dbHost = getenv('STUDYSPACE_DB_HOST') ?: '127.0.0.1';
$dbPort = getenv('STUDYSPACE_DB_PORT') ?: '3306';
$dbName = getenv('STUDYSPACE_DB_NAME') ?: 'studyspace_db';
$dbUser = getenv('STUDYSPACE_DB_USER') ?: 'root';
$dbPass = getenv('STUDYSPACE_DB_PASS');
if ($dbPass === false) {
    $dbPass = '';
}
$dbCharset = 'utf8mb4';

$dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset={$dbCharset}";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, $options);
} catch (PDOException $e) {
    http_response_code(500);
    $dbErrorMessage = $e->getMessage();
    require APP_ROOT . '/includes/db-error.php';
    exit;
}
