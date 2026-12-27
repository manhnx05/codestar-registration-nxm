<?php
declare(strict_types=1);

namespace App\Services;

use App\Exceptions\RegistrationException;
use App\Repositories\StudentRepository;
use App\Support\Helpers;
use Psr\Log\LoggerInterface;

final class AuthService
{
    public function __construct(
        private readonly StudentRepository $students,
        private readonly LoggerInterface $logger,
        private readonly string $adminEmail,
        private readonly string $adminPasswordHash,
    ) {
    }

    public function login(string $email, string $password): ?array
    {
        Helpers::startSession();
        $email = strtolower(trim($email));
        $user = null;

        if ($email === strtolower($this->adminEmail)) {
            if (password_verify($password, $this->adminPasswordHash)) {
                $user = ['role' => 'admin', 'email' => strtolower($this->adminEmail)];
            }
        } else {
            try {
                $student = $this->students->findByEmail($email);
            } catch (RegistrationException $exception) {
                $this->logger->error('Could not read student credentials.', ['exception' => $exception]);
                throw $exception;
            }

            if ($student !== null && password_verify($password, $student->passwordHash)) {
                $user = ['role' => 'student', 'email' => $student->email];
            }
        }

        if ($user === null) {
            $this->logger->warning('Login attempt rejected.');
            return null;
        }

        if (!session_regenerate_id(true)) {
            $exception = new RegistrationException('Không thể tạo phiên đăng nhập an toàn.');
            $this->logger->error($exception->getMessage(), ['exception' => $exception]);
            throw $exception;
        }

        $_SESSION['user'] = $user;
        unset($_SESSION['csrf_token']);

        return $user;
    }

    public function currentUser(): ?array
    {
        Helpers::startSession();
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

    public function hasRole(string $role): bool
    {
        return ($this->currentUser()['role'] ?? null) === $role;
    }

    public function logout(): void
    {
        Helpers::startSession();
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

        if (!session_destroy()) {
            throw new RegistrationException('Không thể kết thúc phiên đăng nhập.');
        }
    }
}
