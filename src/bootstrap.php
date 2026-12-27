<?php
declare(strict_types=1);

use App\Repositories\JsonStudentRepository;
use App\Exceptions\RegistrationException;
use App\Services\AuthService;
use App\Services\StudentService;
use App\Support\Helpers;
use Dotenv\Dotenv;
use Monolog\Handler\StreamHandler;
use Monolog\Logger;

$projectRoot = dirname(__DIR__);
require_once $projectRoot . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';

Dotenv::createImmutable($projectRoot)->safeLoad();
Helpers::startSession();

$logDirectory = $projectRoot . DIRECTORY_SEPARATOR . 'logs';
if (!is_dir($logDirectory) && !mkdir($logDirectory, 0750, true) && !is_dir($logDirectory)) {
    throw new RuntimeException('Không thể tạo thư mục log.');
}

$logger = new Logger('codestar');
$logLevel = ($_ENV['APP_ENV'] ?? 'production') === 'local' ? Logger::DEBUG : Logger::INFO;
$logger->pushHandler(new StreamHandler(
    $logDirectory . DIRECTORY_SEPARATOR . 'app.log',
    $logLevel,
));

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if ((error_reporting() & $severity) === 0) {
        return false;
    }

    throw new \ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(static function (\Throwable $exception) use ($logger): void {
    $logger->error('Unhandled application exception.', ['exception' => $exception]);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=UTF-8');
    }

    echo 'Đã xảy ra lỗi hệ thống. Vui lòng thử lại sau.';
});

$logger->debug('Application services initialized.');

$adminEmail = $_ENV['ADMIN_EMAIL'] ?? '';
$adminPasswordHash = $_ENV['ADMIN_PASSWORD_HASH'] ?? '';
if ($adminEmail === '' || $adminPasswordHash === '') {
    throw new RegistrationException('Thiếu cấu hình tài khoản quản trị trong file .env.');
}

$studentRepository = new JsonStudentRepository(
    $projectRoot . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'students.json'
);
$app = [
    'logger' => $logger,
    'students' => new StudentService(
        $studentRepository,
        $logger,
        $projectRoot . DIRECTORY_SEPARATOR . 'uploads',
        $adminEmail,
    ),
    'auth' => new AuthService(
        $studentRepository,
        $logger,
        $adminEmail,
        $adminPasswordHash,
    ),
];

return $app;
