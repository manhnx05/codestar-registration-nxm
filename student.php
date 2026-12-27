<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'auth.php';
$user = require_role('student');
$student = null;

foreach (read_students() as $record) {
    if (is_array($record) && isset($record['email']) && strcasecmp((string) $record['email'], $user['email']) === 0) {
        $student = $record;
        break;
    }
}
?>
<?php
$pageTitle = 'Đơn đăng ký của tôi - Codestar';
require __DIR__ . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . 'header.php';
?>
<main class="container py-5">
    <header class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h2 mb-1">Đơn đăng ký của tôi</h1>
            <p class="muted mb-0">Cổng đăng ký học Codestar</p>
        </div>
        <form method="post" action="logout.php">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <button class="btn btn-outline-light" type="submit">Đăng xuất</button>
        </form>
    </header>
    <?php if ($student === null): ?>
        <div class="alert alert-warning">Không tìm thấy đơn đăng ký gắn với tài khoản này.</div>
    <?php else: ?>
        <section class="card shadow-lg">
            <div class="card-body p-4 p-md-5">
                <h2 class="h4 mb-4">Thông tin học viên</h2>
                <dl class="row mb-4">
                    <dt class="col-sm-4 detail-label">Họ và tên</dt><dd class="col-sm-8"><?= e($student['name'] ?? '') ?></dd>
                    <dt class="col-sm-4 detail-label">Email</dt><dd class="col-sm-8"><?= e($student['email'] ?? '') ?></dd>
                    <dt class="col-sm-4 detail-label">Số điện thoại</dt><dd class="col-sm-8"><?= e($student['phone'] ?? '') ?></dd>
                    <dt class="col-sm-4 detail-label">Ngày sinh</dt><dd class="col-sm-8"><?= e($student['birth_date'] ?? '') ?></dd>
                    <dt class="col-sm-4 detail-label">Ngày đăng ký</dt><dd class="col-sm-8"><?= e($student['created_at'] ?? '') ?></dd>
                </dl>
                <?php if (isset($student['id']) && is_string($student['id'])): ?>
                    <h3 class="h5">Ảnh giấy tờ đã gửi</h3>
                    <img class="img-fluid rounded border border-secondary" style="max-height: 480px" src="image.php?id=<?= e($student['id']) ?>" alt="Ảnh giấy tờ đính kèm">
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>
</main>
<?php require __DIR__ . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
