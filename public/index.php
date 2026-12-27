<?php
declare(strict_types=1);

use App\Exceptions\RegistrationException;
use App\Exceptions\ValidationException;
use App\Support\Helpers;

$app = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'bootstrap.php';
$user = $app['auth']->currentUser();
if ($user !== null) {
    header('Location: ' . ($user['role'] === 'admin' ? 'admin.php' : 'student.php'));
    exit;
}

$old = ['name' => '', 'email' => '', 'phone' => '', 'birth_date' => ''];
$errors = [];
$formError = null;
$flash = Helpers::getFlash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $field => $_) {
        $old[$field] = is_string($_POST[$field] ?? null) ? trim($_POST[$field]) : '';
    }

    if (!Helpers::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        $formError = 'Phiên gửi form không hợp lệ. Vui lòng tải lại trang.';
        $app['logger']->warning('Invalid CSRF token on student registration.');
    } else {
        try {
            $app['students']->register($_POST, $_FILES['attachment'] ?? []);
            Helpers::setFlash('success', 'Đăng ký thành công. Bạn có thể đăng nhập để xem lại đơn.');
            header('Location: index.php');
            exit;
        } catch (ValidationException $exception) {
            $errors = $exception->errors;
        } catch (RegistrationException $exception) {
            $app['logger']->error('Student registration failed.', ['exception' => $exception]);
            $formError = 'Không thể lưu đơn đăng ký. Vui lòng thử lại sau.';
        } catch (\Throwable $exception) {
            $app['logger']->error('Unexpected registration error.', ['exception' => $exception]);
            $formError = 'Đã xảy ra lỗi hệ thống. Vui lòng thử lại sau.';
        }
    }
}

$pageTitle = 'Cổng đăng ký học Codestar';
require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . 'header.php';
?>
<main class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8 col-xl-7">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h2 mb-1">Cổng đăng ký học Codestar</h1>
                    <p class="muted mb-0">Đăng ký khóa học và tạo tài khoản học viên</p>
                </div>
                <a class="btn btn-outline-secondary" href="login.php">Đăng nhập</a>
            </div>

            <?php if ($flash !== null): ?>
                <div class="alert alert-<?= Helpers::e($flash['type'] ?? 'info') ?>" role="alert"><?= Helpers::e($flash['message'] ?? '') ?></div>
            <?php endif; ?>
            <?php if ($formError !== null): ?>
                <div class="alert alert-danger" role="alert"><?= Helpers::e($formError) ?></div>
            <?php endif; ?>

            <section class="card shadow-sm">
                <div class="card-body p-4 p-md-5">
                    <form method="post" enctype="multipart/form-data" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
                        <input type="hidden" name="MAX_FILE_SIZE" value="2097152">

                        <div class="mb-3">
                            <label for="name" class="form-label">Họ và tên</label>
                            <input id="name" name="name" class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>" value="<?= Helpers::e($old['name']) ?>" maxlength="50" autocomplete="name" required>
                            <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= Helpers::e($errors['name']) ?></div><?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input id="email" name="email" type="email" class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>" value="<?= Helpers::e($old['email']) ?>" autocomplete="email" required>
                            <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= Helpers::e($errors['email']) ?></div><?php endif; ?>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">Số điện thoại</label>
                                <input id="phone" name="phone" type="tel" class="form-control<?= isset($errors['phone']) ? ' is-invalid' : '' ?>" value="<?= Helpers::e($old['phone']) ?>" inputmode="numeric" autocomplete="tel" required>
                                <?php if (isset($errors['phone'])): ?><div class="invalid-feedback"><?= Helpers::e($errors['phone']) ?></div><?php endif; ?>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="birth_date" class="form-label">Ngày sinh</label>
                                <input id="birth_date" name="birth_date" type="date" class="form-control<?= isset($errors['birth_date']) ? ' is-invalid' : '' ?>" value="<?= Helpers::e($old['birth_date']) ?>" required>
                                <?php if (isset($errors['birth_date'])): ?><div class="invalid-feedback"><?= Helpers::e($errors['birth_date']) ?></div><?php endif; ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Mật khẩu</label>
                            <input id="password" name="password" type="password" class="form-control<?= isset($errors['password']) ? ' is-invalid' : '' ?>" minlength="8" maxlength="200" autocomplete="new-password" required>
                            <div class="form-text">Tối thiểu 8 ký tự để dùng cho lần đăng nhập sau.</div>
                            <?php if (isset($errors['password'])): ?><div class="invalid-feedback"><?= Helpers::e($errors['password']) ?></div><?php endif; ?>
                        </div>

                        <div class="mb-4">
                            <label for="attachment" class="form-label">Ảnh CCCD hoặc thẻ sinh viên</label>
                            <input id="attachment" name="attachment" type="file" accept="image/jpeg,image/png,image/webp" class="form-control<?= isset($errors['attachment']) ? ' is-invalid' : '' ?>" required>
                            <div class="form-text">JPEG, PNG hoặc WebP; tối đa 2MB.</div>
                            <?php if (isset($errors['attachment'])): ?><div class="invalid-feedback"><?= Helpers::e($errors['attachment']) ?></div><?php endif; ?>
                        </div>

                        <button class="btn btn-primary btn-lg w-100" type="submit">Gửi đơn đăng ký</button>
                    </form>
                </div>
            </section>
        </div>
    </div>
</main>
<?php require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
