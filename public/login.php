<?php
declare(strict_types=1);

use App\Exceptions\RegistrationException;
use App\Support\Helpers;

$app = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'bootstrap.php';
$user = $app['auth']->currentUser();
if ($user !== null) {
    header('Location: ' . ($user['role'] === 'admin' ? 'admin.php' : 'student.php'));
    exit;
}

$email = '';
$error = null;
$flash = Helpers::getFlash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : ''));

    if (!Helpers::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        $error = 'Phiên gửi form không hợp lệ. Vui lòng tải lại trang.';
        $app['logger']->warning('Invalid CSRF token on login.');
    } else {
        try {
            $user = $app['auth']->login(
                $email,
                is_string($_POST['password'] ?? null) ? $_POST['password'] : '',
            );

            if ($user === null) {
                $error = 'Email hoặc mật khẩu không chính xác.';
            } else {
                header('Location: ' . ($user['role'] === 'admin' ? 'admin.php' : 'student.php'));
                exit;
            }
        } catch (RegistrationException $exception) {
            $app['logger']->error('Login failed because of an application error.', ['exception' => $exception]);
            $error = 'Không thể đăng nhập lúc này. Vui lòng thử lại sau.';
        } catch (\Throwable $exception) {
            $app['logger']->error('Unexpected login error.', ['exception' => $exception]);
            $error = 'Đã xảy ra lỗi hệ thống. Vui lòng thử lại sau.';
        }
    }
}

$pageTitle = 'Đăng nhập - Codestar';
require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . 'header.php';
?>
<main class="container py-5">
    <div class="row justify-content-center">
        <div class="col-sm-10 col-md-7 col-lg-5">
            <a class="link-primary text-decoration-none" href="index.php">&larr; Cổng đăng ký học</a>
            <section class="card shadow-sm mt-3">
                <div class="card-body p-4 p-md-5">
                    <h1 class="h3 mb-2">Đăng nhập</h1>
                    <p class="muted mb-4">Dành cho học viên và quản trị viên.</p>
                    <?php if ($flash !== null): ?>
                        <div class="alert alert-<?= Helpers::e($flash['type'] ?? 'info') ?>" role="alert"><?= Helpers::e($flash['message'] ?? '') ?></div>
                    <?php endif; ?>
                    <?php if ($error !== null): ?>
                        <div class="alert alert-danger" role="alert"><?= Helpers::e($error) ?></div>
                    <?php endif; ?>
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input id="email" name="email" type="email" class="form-control" value="<?= Helpers::e($email) ?>" autocomplete="username" required>
                        </div>
                        <div class="mb-4">
                            <label for="password" class="form-label">Mật khẩu</label>
                            <input id="password" name="password" type="password" class="form-control" autocomplete="current-password" required>
                        </div>
                        <button class="btn btn-primary btn-lg w-100" type="submit">Đăng nhập</button>
                    </form>
                    <p class="muted mt-4 mb-0">Chưa có tài khoản? <a class="link-primary" href="index.php">Đăng ký học</a></p>
                </div>
            </section>
        </div>
    </div>
</main>
<?php require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
