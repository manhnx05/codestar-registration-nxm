<?php
declare(strict_types=1);

use App\Exceptions\RegistrationException;
use App\Support\Helpers;

$app = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Phương thức không được hỗ trợ.');
}

if (!Helpers::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    $app['logger']->warning('Invalid CSRF token on logout.');
    exit('Yêu cầu không hợp lệ. Vui lòng thử lại.');
}

try {
    $app['auth']->logout();
    header('Location: login.php');
    exit;
} catch (RegistrationException $exception) {
    $app['logger']->error('Logout failed.', ['exception' => $exception]);
    http_response_code(500);
    exit('Không thể đăng xuất lúc này.');
} catch (\Throwable $exception) {
    $app['logger']->error('Unexpected logout error.', ['exception' => $exception]);
    http_response_code(500);
    exit('Đã xảy ra lỗi hệ thống.');
}
