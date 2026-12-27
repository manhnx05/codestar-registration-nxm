<?php
declare(strict_types=1);

use App\Exceptions\RegistrationException;

$app = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'bootstrap.php';
$user = $app['auth']->currentUser();
if ($user === null) {
    http_response_code(403);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    exit;
}

$id = $_GET['id'] ?? null;
if (!is_string($id) || preg_match('/^[a-f0-9]{32}$/', $id) !== 1) {
    http_response_code(404);
    exit;
}

try {
    $student = $app['students']->findById($id);
} catch (RegistrationException $exception) {
    $app['logger']->error('Could not load an attachment record.', ['exception' => $exception]);
    http_response_code(500);
    exit('Không thể tải ảnh lúc này.');
} catch (\Throwable $exception) {
    $app['logger']->error('Unexpected attachment error.', ['exception' => $exception]);
    http_response_code(500);
    exit('Đã xảy ra lỗi hệ thống.');
}

if (
    $student === null
    || ($user['role'] !== 'admin' && strcasecmp($student->email, $user['email']) !== 0)
) {
    http_response_code(404);
    exit;
}

if (preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $student->attachment) !== 1) {
    http_response_code(404);
    exit;
}

$mime = match (pathinfo($student->attachment, PATHINFO_EXTENSION)) {
    'jpg' => 'image/jpeg',
    'png' => 'image/png',
    'webp' => 'image/webp',
    default => null,
};
$path = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $student->attachment;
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
