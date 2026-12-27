<?php
declare(strict_types=1);

function validate_registration(array $input): array
{
    $values = [
        'name' => trim(is_string($input['name'] ?? null) ? $input['name'] : ''),
        'email' => strtolower(trim(is_string($input['email'] ?? null) ? $input['email'] : '')),
        'phone' => trim(is_string($input['phone'] ?? null) ? $input['phone'] : ''),
        'birth_date' => trim(is_string($input['birth_date'] ?? null) ? $input['birth_date'] : ''),
        'password' => is_string($input['password'] ?? null) ? $input['password'] : '',
    ];
    $errors = [];

    $nameLength = mb_strlen($values['name'], 'UTF-8');
    if ($nameLength < 2 || $nameLength > 50) {
        $errors['name'] = 'Họ và tên phải có từ 2 đến 50 ký tự.';
    } elseif (preg_match("/^[\\p{Latin}\\p{M}]+(?:[ '-][\\p{Latin}\\p{M}]+)*$/u", $values['name']) !== 1) {
        $errors['name'] = 'Họ và tên chỉ được chứa chữ tiếng Việt, khoảng trắng, dấu nháy hoặc dấu gạch nối.';
    }

    if (filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Vui lòng nhập địa chỉ email hợp lệ.';
    }

    if (preg_match('/^(03|05|07|08|09)[0-9]{8}$/', $values['phone']) !== 1) {
        $errors['phone'] = 'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng 03, 05, 07, 08 hoặc 09.';
    }

    $birthDate = preg_match('/^\d{4}-\d{2}-\d{2}\z/', $values['birth_date']) === 1
        ? DateTimeImmutable::createFromFormat('!Y-m-d', $values['birth_date'])
        : false;
    $dateErrors = DateTimeImmutable::getLastErrors();
    if (
        $birthDate === false
        || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
        || $birthDate->format('Y-m-d') !== $values['birth_date']
    ) {
        $errors['birth_date'] = 'Vui lòng nhập ngày sinh hợp lệ.';
    } else {
        $today = new DateTimeImmutable('today');
        if ($birthDate > $today || $birthDate->diff($today)->y < 16) {
            $errors['birth_date'] = 'Học viên phải từ đủ 16 tuổi trở lên.';
        }
    }

    if (strlen($values['password']) < 8 || strlen($values['password']) > 200) {
        $errors['password'] = 'Mật khẩu phải có từ 8 đến 200 byte.';
    }

    return [$values, $errors];
}

function validate_upload(array $file): array
{
    if (!isset($file['error']) || !is_int($file['error'])) {
        return ['error' => 'Tệp tải lên không hợp lệ.', 'mime' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $message = match ($file['error']) {
            UPLOAD_ERR_NO_FILE => 'Vui lòng đính kèm ảnh CCCD hoặc thẻ sinh viên.',
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ảnh không được vượt quá 2MB.',
            default => 'Không thể tải ảnh lên. Vui lòng thử lại.',
        };

        return ['error' => $message, 'mime' => null];
    }

    $temporaryPath = $file['tmp_name'] ?? null;
    $size = $file['size'] ?? null;
    if (
        !is_string($temporaryPath)
        || !is_uploaded_file($temporaryPath)
        || !is_int($size)
        || $size < 1
        || $size > 2 * 1024 * 1024
    ) {
        return ['error' => 'Ảnh phải có dung lượng lớn hơn 0 và không vượt quá 2MB.', 'mime' => null];
    }

    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $fileInfo->file($temporaryPath);
    if (!is_string($mime) || !in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        return ['error' => 'Chỉ chấp nhận ảnh JPEG, PNG hoặc WebP.', 'mime' => null];
    }

    return ['error' => null, 'mime' => $mime];
}
