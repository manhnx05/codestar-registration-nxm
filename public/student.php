<?php
declare(strict_types=1);

use App\Exceptions\RegistrationException;
use App\Support\Helpers;

$app = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'bootstrap.php';
$user = $app['auth']->currentUser();
if ($user === null) {
    header('Location: login.php');
    exit;
}

$student = null;
$pageError = null;
if ($user['role'] !== 'student') {
    http_response_code(403);
    $app['logger']->warning('A non-student user tried to open the student page.');
    $pageError = 'Bạn không có quyền truy cập trang này.';
} else {
    try {
        $student = $app['students']->findByEmail($user['email']);
    } catch (RegistrationException $exception) {
        $app['logger']->error('Student could not load their application.', ['exception' => $exception]);
        $pageError = 'Không thể tải đơn đăng ký. Vui lòng thử lại sau.';
    } catch (\Throwable $exception) {
        $app['logger']->error('Unexpected student page error.', ['exception' => $exception]);
        $pageError = 'Đã xảy ra lỗi hệ thống. Vui lòng thử lại sau.';
    }
}

$pageTitle = 'Đơn đăng ký của tôi - Codestar';
require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . 'header.php';
?>
<main class="container py-5">
    <header class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h2 mb-1">Đơn đăng ký của tôi</h1>
            <p class="muted mb-0">Cổng đăng ký học Codestar</p>
        </div>
        <?php if ($user['role'] === 'student'): ?>
            <form method="post" action="logout.php">
                <input type="hidden" name="csrf_token" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
                <button class="btn btn-outline-secondary" type="submit">Đăng xuất</button>
            </form>
        <?php endif; ?>
    </header>
    <?php if ($pageError !== null): ?>
        <div class="alert alert-danger" role="alert"><?= Helpers::e($pageError) ?></div>
    <?php elseif ($student === null): ?>
        <div class="alert alert-warning">Không tìm thấy đơn đăng ký gắn với tài khoản này.</div>
    <?php else: ?>
        <section class="card shadow-sm">
            <div class="card-body p-4 p-md-5">
                <h2 class="h4 mb-4">Thông tin học viên</h2>
                <dl class="row mb-4">
                    <dt class="col-sm-4 detail-label">Họ và tên</dt><dd class="col-sm-8"><?= Helpers::e($student->name) ?></dd>
                    <dt class="col-sm-4 detail-label">Email</dt><dd class="col-sm-8"><?= Helpers::e($student->email) ?></dd>
                    <dt class="col-sm-4 detail-label">Số điện thoại</dt><dd class="col-sm-8"><?= Helpers::e($student->phone) ?></dd>
                    <dt class="col-sm-4 detail-label">Ngày sinh</dt><dd class="col-sm-8"><?= Helpers::e($student->birthDate) ?></dd>
                    <dt class="col-sm-4 detail-label">Ngày đăng ký</dt><dd class="col-sm-8"><?= Helpers::e($student->createdAt) ?></dd>
                </dl>
                <h3 class="h5">Ảnh giấy tờ đã gửi</h3>
                <img class="img-fluid rounded border" style="max-height: 480px" src="image.php?id=<?= Helpers::e($student->id) ?>" alt="Ảnh giấy tờ đính kèm">
            </div>
        </section>
    <?php endif; ?>
</main>
<?php require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
