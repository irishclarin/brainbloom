<?php
require_once __DIR__ . '/../includes/app.php';

if (!current_user($pdo)) {
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Please sign in.']);
    exit;
}

$audiences = ['College', 'Board Exam', 'Academic Pressure', 'Major Exams'];
$audience = $_GET['audience'] ?? '';
if (!in_array($audience, $audiences, true)) {
    $audience = null;
}

$quote = random_quote($pdo, $audience);
json_response([
    'success' => true,
    'quote' => $quote['quote'],
    'author' => $quote['author'],
    'audience' => $quote['audience'],
]);
