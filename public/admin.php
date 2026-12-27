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

$students = [];
$pageError = null;
if ($user['role'] !== 'admin') {
    http_response_code(403);
    $app['logger']->warning('A non-admin user tried to open the admin page.');
    $pageError = 'Bạn không có quyền truy cập trang này.';
} else {
    try {
        $students = $app['students']->all();
    } catch (RegistrationException $exception) {
        $app['logger']->error('Admin could not load student list.', ['exception' => $exception]);
        $pageError = 'Không thể tải danh sách học viên. Vui lòng thử lại sau.';
    } catch (\Throwable $exception) {
        $app['logger']->error('Unexpected admin page error.', ['exception' => $exception]);
        $pageError = 'Đã xảy ra lỗi hệ thống. Vui lòng thử lại sau.';
    }
}

$pageTitle = 'Quản trị - Codestar';
require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . 'header.php';
?>
<main class="container-fluid container-xl py-5">
    <header class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h2 mb-1">Quản lý đơn đăng ký</h1>
            <p class="muted mb-0">Có <?= count($students) ?> đơn đăng ký</p>
        </div>
        <?php if ($user['role'] === 'admin'): ?>
            <form method="post" action="logout.php">
                <input type="hidden" name="csrf_token" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
                <button class="btn btn-outline-secondary" type="submit">Đăng xuất</button>
            </form>
        <?php endif; ?>
    </header>
    <?php if ($pageError !== null): ?>
        <div class="alert alert-danger" role="alert"><?= Helpers::e($pageError) ?></div>
    <?php elseif ($students === []): ?>
        <div class="card"><div class="card-body muted">Chưa có đơn đăng ký nào.</div></div>
    <?php else: ?>
        <section class="card shadow-sm">
            <div class="card-body p-3 p-md-4">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                        <tr>
                            <th>Họ tên</th><th>Email</th><th>Điện thoại</th><th>Ngày sinh</th><th>Ngày đăng ký</th><th>Ảnh đính kèm</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td><?= Helpers::e($student->name) ?></td>
                                <td><?= Helpers::e($student->email) ?></td>
                                <td><?= Helpers::e($student->phone) ?></td>
                                <td><?= Helpers::e($student->birthDate) ?></td>
                                <td><?= Helpers::e($student->createdAt) ?></td>
                                <td><a class="link-primary" href="image.php?id=<?= Helpers::e($student->id) ?>" target="_blank" rel="noopener">Xem ảnh</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    <?php endif; ?>
</main>
<?php require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
