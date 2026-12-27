<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'helpers.php';

const ADMIN_EMAIL = 'admin@codestar.vn';
const ADMIN_PASSWORD_HASH = '$2y$12$b/e5hJ9c.TJwGSZaZPgjzuxKex36Sx6iOC44KurQM6s/unw86lbia';

function current_user(): ?array
{
    $user = $_SESSION['user'] ?? null;
    if (
        !is_array($user)
        || !isset($user['role'], $user['email'])
        || !is_string($user['role'])
        || !is_string($user['email'])
    ) {
        return null;
    }

    return $user;
}

function authenticate_user(string $email, string $password): ?array
{
    if (strtolower($email) === ADMIN_EMAIL) {
        return password_verify($password, ADMIN_PASSWORD_HASH)
            ? ['role' => 'admin', 'email' => ADMIN_EMAIL]
            : null;
    }

    foreach (read_students() as $student) {
        if (
            is_array($student)
            && isset($student['email'], $student['password_hash'])
            && is_string($student['email'])
            && is_string($student['password_hash'])
            && strtolower($student['email']) === strtolower($email)
            && password_verify($password, $student['password_hash'])
        ) {
            return ['role' => 'student', 'email' => strtolower($student['email'])];
        }
    }

    return null;
}

function login_user(array $user): void
{
    if (!session_regenerate_id(true)) {
        throw new RuntimeException('Không thể tạo phiên đăng nhập an toàn.');
    }

    $_SESSION['user'] = $user;
    unset($_SESSION['csrf_token']);
}

function require_role(string $role): array
{
    $user = current_user();
    if ($user === null) {
        header('Location: login.php');
        exit;
    }

    if ($user['role'] !== $role) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        exit('Bạn không có quyền truy cập trang này.');
    }

    return $user;
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }

    session_destroy();
}
