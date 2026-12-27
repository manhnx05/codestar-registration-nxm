<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'auth.php';
require_role('admin');
$students = read_students();
?>
<?php
$pageTitle = 'Quản trị - Codestar';
require __DIR__ . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . 'header.php';
?>
<main class="container-fluid container-xl py-5">
    <header class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h2 mb-1">Quản lý đơn đăng ký</h1>
            <p class="muted mb-0">Có <?= count($students) ?> đơn đăng ký</p>
        </div>
        <form method="post" action="logout.php">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <button class="btn btn-outline-light" type="submit">Đăng xuất</button>
        </form>
    </header>
    <section class="card shadow-lg">
        <div class="card-body p-3 p-md-4">
            <?php if ($students === []): ?>
                <p class="muted mb-0">Chưa có đơn đăng ký nào.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                        <tr>
                            <th>Họ tên</th><th>Email</th><th>Điện thoại</th><th>Ngày sinh</th><th>Ngày đăng ký</th><th>Ảnh đính kèm</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($students as $student): ?>
                            <?php if (!is_array($student)): continue; endif; ?>
                            <tr>
                                <td><?= e($student['name'] ?? '') ?></td>
                                <td><?= e($student['email'] ?? '') ?></td>
                                <td><?= e($student['phone'] ?? '') ?></td>
                                <td><?= e($student['birth_date'] ?? '') ?></td>
                                <td><?= e($student['created_at'] ?? '') ?></td>
                                <td>
                                    <?php if (isset($student['id']) && is_string($student['id'])): ?>
                                        <a class="link-info" href="image.php?id=<?= e($student['id']) ?>" target="_blank" rel="noopener">Xem ảnh</a>
                                    <?php else: ?>
                                        <span class="muted">Không có ảnh</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php require __DIR__ . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
