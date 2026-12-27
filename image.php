<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'auth.php';
$user = current_user();
if ($user === null) {
    http_response_code(403);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    exit;
}

$recordId = $_GET['id'] ?? null;
if (!is_string($recordId) || preg_match('/^[a-f0-9]{32}$/', $recordId) !== 1) {
    http_response_code(404);
    exit;
}

$record = null;
foreach (read_students() as $student) {
    if (
        is_array($student)
        && isset($student['id'])
        && is_string($student['id'])
        && hash_equals($student['id'], $recordId)
    ) {
        $record = $student;
        break;
    }
}

if ($record === null || ($user['role'] !== 'admin' && strcasecmp((string) ($record['email'] ?? ''), $user['email']) !== 0)) {
    http_response_code(404);
    exit;
}

$fileName = $record['attachment'] ?? null;
if (!is_string($fileName) || preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $fileName) !== 1) {
    http_response_code(404);
    exit;
}

$mime = match (pathinfo($fileName, PATHINFO_EXTENSION)) {
    'jpg' => 'image/jpeg',
    'png' => 'image/png',
    'webp' => 'image/webp',
    default => null,
};
$path = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $fileName;
$contents = $mime !== null && is_file($path) ? file_get_contents($path) : false;
if ($mime === null || $contents === false) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . strlen($contents));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
echo $contents;
