<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'auth.php';

$user = current_user();
if ($user !== null) {
    header('Location: ' . ($user['role'] === 'admin' ? 'admin.php' : 'student.php'));
    exit;
}

$email = '';
$error = null;
$flash = get_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $email = strtolower(trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : ''));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $user = authenticate_user($email, $password);

    if ($user === null) {
        $error = 'Email hoặc mật khẩu không chính xác.';
    } else {
        try {
            login_user($user);
            header('Location: ' . ($user['role'] === 'admin' ? 'admin.php' : 'student.php'));
            exit;
        } catch (RuntimeException $exception) {
            error_log($exception->getMessage());
            $error = 'Không thể tạo phiên đăng nhập an toàn. Vui lòng thử lại.';
        }
    }
}
?>
<?php
$pageTitle = 'Đăng nhập - Codestar';
require __DIR__ . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . 'header.php';
?>
<main class="container py-5">
    <div class="row justify-content-center">
        <div class="col-sm-10 col-md-7 col-lg-5">
            <a class="link-light text-decoration-none" href="index.php">&larr; Cổng đăng ký học</a>
            <section class="card shadow-lg mt-3">
                <div class="card-body p-4 p-md-5">
                    <h1 class="h3 mb-2">Đăng nhập</h1>
                    <p class="muted mb-4">Dành cho học viên và quản trị viên.</p>
                    <?php if ($flash !== null): ?>
                        <div class="alert alert-<?= e($flash['type'] ?? 'info') ?>" role="alert"><?= e($flash['message'] ?? '') ?></div>
                    <?php endif; ?>
                    <?php if ($error !== null): ?>
                        <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
                    <?php endif; ?>
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input id="email" name="email" type="email" class="form-control" value="<?= e($email) ?>" autocomplete="username" required>
                        </div>
                        <div class="mb-4">
                            <label for="password" class="form-label">Mật khẩu</label>
                            <input id="password" name="password" type="password" class="form-control" autocomplete="current-password" required>
                        </div>
                        <button class="btn btn-primary btn-lg w-100" type="submit">Đăng nhập</button>
                    </form>
                    <p class="muted mt-4 mb-0">Chưa có tài khoản? <a class="link-light" href="index.php">Đăng ký học</a></p>
                </div>
            </section>
        </div>
    </div>
</main>
<?php require __DIR__ . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
