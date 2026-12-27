<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'helpers.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'validate.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'auth.php';

if (current_user() !== null) {
    header('Location: ' . (current_user()['role'] === 'admin' ? 'admin.php' : 'student.php'));
    exit;
}

$old = ['name' => '', 'email' => '', 'phone' => '', 'birth_date' => ''];
$errors = [];
$formError = null;
$flash = get_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    [$values, $errors] = validate_registration($_POST);
    $old = [
        'name' => $values['name'],
        'email' => $values['email'],
        'phone' => $values['phone'],
        'birth_date' => $values['birth_date'],
    ];

    $upload = $_FILES['attachment'] ?? null;
    $uploadResult = is_array($upload)
        ? validate_upload($upload)
        : ['error' => 'Vui lòng đính kèm ảnh CCCD hoặc thẻ sinh viên.', 'mime' => null];
    if ($uploadResult['error'] !== null) {
        $errors['attachment'] = $uploadResult['error'];
    }

    if (strcasecmp($values['email'], ADMIN_EMAIL) === 0) {
        $errors['email'] = 'Email này được dành riêng cho tài khoản quản trị.';
    }

    if ($errors === []) {
        $uploadDirectory = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';
        if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0750, true) && !is_dir($uploadDirectory)) {
            $formError = 'Không thể chuẩn bị thư mục lưu ảnh. Vui lòng thử lại sau.';
        } else {
            $extension = match ($uploadResult['mime']) {
                'image/jpeg' => '.jpg',
                'image/png' => '.png',
                'image/webp' => '.webp',
                default => null,
            };

            if ($extension === null) {
                $formError = 'Định dạng ảnh không được hỗ trợ.';
            } else {
                $fileName = bin2hex(random_bytes(16)) . $extension;
                $destination = $uploadDirectory . DIRECTORY_SEPARATOR . $fileName;
                if (!move_uploaded_file($upload['tmp_name'], $destination)) {
                    $formError = 'Không thể lưu ảnh tải lên. Vui lòng thử lại.';
                } else {
                    try {
                        $student = [
                            'id' => bin2hex(random_bytes(16)),
                            'name' => $values['name'],
                            'email' => $values['email'],
                            'phone' => $values['phone'],
                            'birth_date' => $values['birth_date'],
                            'password_hash' => password_hash($values['password'], PASSWORD_DEFAULT),
                            'attachment' => $fileName,
                            'created_at' => (new DateTimeImmutable())->format(DATE_ATOM),
                        ];
                        if (!add_student($student)) {
                            unlink($destination);
                            $errors['email'] = 'Email này đã được đăng ký.';
                        } else {
                            set_flash('success', 'Đăng ký thành công. Bạn có thể đăng nhập để xem lại đơn.');
                            header('Location: index.php');
                            exit;
                        }
                    } catch (RuntimeException $exception) {
                        unlink($destination);
                        error_log($exception->getMessage());
                        $formError = 'Không thể lưu đơn đăng ký. Vui lòng thử lại sau.';
                    }
                }
            }
        }
    }
}
?>
<?php
$pageTitle = 'Cổng đăng ký học Codestar';
require __DIR__ . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . 'header.php';
?>
<main class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8 col-xl-7">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h2 mb-1">Cổng đăng ký học Codestar</h1>
                    <p class="muted mb-0">Đăng ký khóa học và tạo tài khoản học viên</p>
                </div>
                <a class="btn btn-outline-light" href="login.php">Đăng nhập</a>
            </div>

            <?php if ($flash !== null): ?>
                <div class="alert alert-<?= e($flash['type'] ?? 'info') ?>" role="alert"><?= e($flash['message'] ?? '') ?></div>
            <?php endif; ?>
            <?php if ($formError !== null): ?>
                <div class="alert alert-danger" role="alert"><?= e($formError) ?></div>
            <?php endif; ?>

            <section class="card shadow-lg">
                <div class="card-body p-4 p-md-5">
                    <form method="post" enctype="multipart/form-data" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="MAX_FILE_SIZE" value="2097152">

                        <div class="mb-3">
                            <label for="name" class="form-label">Họ và tên</label>
                            <input id="name" name="name" class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>" value="<?= e($old['name']) ?>" maxlength="50" autocomplete="name" required>
                            <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= e($errors['name']) ?></div><?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input id="email" name="email" type="email" class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>" value="<?= e($old['email']) ?>" autocomplete="email" required>
                            <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= e($errors['email']) ?></div><?php endif; ?>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">Số điện thoại</label>
                                <input id="phone" name="phone" type="tel" class="form-control<?= isset($errors['phone']) ? ' is-invalid' : '' ?>" value="<?= e($old['phone']) ?>" inputmode="numeric" autocomplete="tel" required>
                                <?php if (isset($errors['phone'])): ?><div class="invalid-feedback"><?= e($errors['phone']) ?></div><?php endif; ?>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="birth_date" class="form-label">Ngày sinh</label>
                                <input id="birth_date" name="birth_date" type="date" class="form-control<?= isset($errors['birth_date']) ? ' is-invalid' : '' ?>" value="<?= e($old['birth_date']) ?>" required>
                                <?php if (isset($errors['birth_date'])): ?><div class="invalid-feedback"><?= e($errors['birth_date']) ?></div><?php endif; ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Mật khẩu</label>
                            <input id="password" name="password" type="password" class="form-control<?= isset($errors['password']) ? ' is-invalid' : '' ?>" minlength="8" maxlength="200" autocomplete="new-password" required>
                            <div class="form-text">Tối thiểu 8 ký tự; dùng mật khẩu này để xem lại đơn đăng ký.</div>
                            <?php if (isset($errors['password'])): ?><div class="invalid-feedback"><?= e($errors['password']) ?></div><?php endif; ?>
                        </div>

                        <div class="mb-4">
                            <label for="attachment" class="form-label">Ảnh CCCD hoặc thẻ sinh viên</label>
                            <input id="attachment" name="attachment" type="file" accept="image/jpeg,image/png,image/webp" class="form-control<?= isset($errors['attachment']) ? ' is-invalid' : '' ?>" required>
                            <div class="form-text">JPEG, PNG hoặc WebP; tối đa 2MB.</div>
                            <?php if (isset($errors['attachment'])): ?><div class="invalid-feedback"><?= e($errors['attachment']) ?></div><?php endif; ?>
                        </div>

                        <button class="btn btn-primary btn-lg w-100" type="submit">Gửi đơn đăng ký</button>
                    </form>
                </div>
            </section>
        </div>
    </div>
</main>
<?php require __DIR__ . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
