<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}

function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function require_valid_csrf(): void
{
    $submittedToken = $_POST['csrf_token'] ?? null;
    $sessionToken = $_SESSION['csrf_token'] ?? null;

    if (
        !is_string($submittedToken)
        || !is_string($sessionToken)
        || !hash_equals($sessionToken, $submittedToken)
    ) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        exit('Yêu cầu không hợp lệ. Vui lòng tải lại trang và thử lại.');
    }
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return is_array($flash) ? $flash : null;
}

function students_file_path(): string
{
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'students.json';
}

function students_lock_path(): string
{
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'students.lock';
}

function ensure_students_file(): void
{
    $directory = dirname(students_file_path());
    if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
        throw new RuntimeException('Không thể tạo thư mục lưu dữ liệu.');
    }

    $lock = fopen(students_lock_path(), 'c');
    if ($lock === false) {
        throw new RuntimeException('Không thể mở khóa dữ liệu.');
    }

    try {
        if (!flock($lock, LOCK_EX)) {
            throw new RuntimeException('Không thể khóa dữ liệu.');
        }

        if (!is_file(students_file_path()) && file_put_contents(students_file_path(), '[]', LOCK_EX) === false) {
            throw new RuntimeException('Không thể khởi tạo tệp dữ liệu.');
        }
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

function read_students(): array
{
    ensure_students_file();
    $lock = fopen(students_lock_path(), 'c');
    if ($lock === false || !flock($lock, LOCK_SH)) {
        if (is_resource($lock)) {
            fclose($lock);
        }
        throw new RuntimeException('Không thể khóa dữ liệu để đọc.');
    }

    try {
        $contents = file_get_contents(students_file_path());
        if ($contents === false) {
            throw new RuntimeException('Không thể đọc tệp dữ liệu.');
        }

        try {
            $students = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Tệp dữ liệu JSON không hợp lệ.', 0, $exception);
        }

        if (!is_array($students)) {
            throw new RuntimeException('Cấu trúc tệp dữ liệu không hợp lệ.');
        }

        return $students;
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

function write_students(array $students): void
{
    ensure_students_file();
    $lock = fopen(students_lock_path(), 'c');
    if ($lock === false || !flock($lock, LOCK_EX)) {
        if (is_resource($lock)) {
            fclose($lock);
        }
        throw new RuntimeException('Không thể khóa dữ liệu để ghi.');
    }

    try {
        try {
            $json = json_encode(
                array_values($students),
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            );
        } catch (JsonException $exception) {
            throw new RuntimeException('Không thể mã hóa dữ liệu JSON.', 0, $exception);
        }

        if (file_put_contents(students_file_path(), $json, LOCK_EX) === false) {
            throw new RuntimeException('Không thể ghi tệp dữ liệu.');
        }
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

function add_student(array $student): bool
{
    ensure_students_file();
    $lock = fopen(students_lock_path(), 'c');
    if ($lock === false || !flock($lock, LOCK_EX)) {
        if (is_resource($lock)) {
            fclose($lock);
        }
        throw new RuntimeException('Không thể khóa dữ liệu để ghi.');
    }

    try {
        $contents = file_get_contents(students_file_path());
        if ($contents === false) {
            throw new RuntimeException('Không thể đọc tệp dữ liệu.');
        }

        try {
            $students = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Tệp dữ liệu JSON không hợp lệ.', 0, $exception);
        }

        if (!is_array($students)) {
            throw new RuntimeException('Cấu trúc tệp dữ liệu không hợp lệ.');
        }

        foreach ($students as $existingStudent) {
            if (
                is_array($existingStudent)
                && isset($existingStudent['email'], $student['email'])
                && strcasecmp((string) $existingStudent['email'], (string) $student['email']) === 0
            ) {
                return false;
            }
        }

        $students[] = $student;
        try {
            $json = json_encode(
                array_values($students),
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            );
        } catch (JsonException $exception) {
            throw new RuntimeException('Không thể mã hóa dữ liệu JSON.', 0, $exception);
        }

        if (file_put_contents(students_file_path(), $json, LOCK_EX) === false) {
            throw new RuntimeException('Không thể ghi tệp dữ liệu.');
        }

        return true;
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}
