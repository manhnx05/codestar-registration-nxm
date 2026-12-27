<?php
declare(strict_types=1);

namespace App\Services;

use App\Exceptions\DuplicateStudentException;
use App\Exceptions\RegistrationException;
use App\Exceptions\ValidationException;
use App\Models\Student;
use App\Repositories\StudentRepository;
use App\Support\Helpers;
use DateTimeImmutable;
use finfo;
use Psr\Log\LoggerInterface;

final class StudentService
{
    private const MAX_UPLOAD_SIZE = 2 * 1024 * 1024;

    private const MIME_EXTENSIONS = [
        'image/jpeg' => '.jpg',
        'image/png' => '.png',
        'image/webp' => '.webp',
    ];

    public function __construct(
        private readonly StudentRepository $students,
        private readonly LoggerInterface $logger,
        private readonly string $uploadDirectory,
        private readonly string $adminEmail,
    ) {
    }

    public function register(array $input, array $upload): Student
    {
        $values = $this->normalizeInput($input);
        $errors = $this->validateFields($values);

        if (strcasecmp($values['email'], $this->adminEmail) === 0) {
            $errors['email'] = 'Email này được dành riêng cho tài khoản quản trị.';
        } elseif (filter_var($values['email'], FILTER_VALIDATE_EMAIL) !== false) {
            try {
                if ($this->students->findByEmail($values['email']) !== null) {
                    $errors['email'] = 'Email này đã được đăng ký.';
                }
            } catch (RegistrationException $exception) {
                $this->logger->error('Could not check for an existing student.', ['exception' => $exception]);
                throw $exception;
            }
        }

        [$mime, $uploadError] = $this->validateUpload($upload);
        if ($uploadError !== null) {
            $errors['attachment'] = $uploadError;
        }

        if ($errors !== []) {
            $this->logger->warning('Student registration validation failed.', [
                'fields' => array_keys($errors),
            ]);
            throw new ValidationException($errors);
        }

        $extension = is_string($mime) ? (self::MIME_EXTENSIONS[$mime] ?? null) : null;
        if ($extension === null) {
            throw new RegistrationException('Định dạng ảnh tải lên không được hỗ trợ.');
        }

        if (!is_dir($this->uploadDirectory)
            && !mkdir($this->uploadDirectory, 0750, true)
            && !is_dir($this->uploadDirectory)
        ) {
            throw new RegistrationException('Không thể tạo thư mục lưu ảnh.');
        }

        $fileName = bin2hex(random_bytes(16)) . $extension;
        $filePath = $this->uploadDirectory . DIRECTORY_SEPARATOR . $fileName;
        $temporaryPath = $upload['tmp_name'];
        $student = new Student(
            bin2hex(random_bytes(16)),
            $values['name'],
            $values['email'],
            $values['phone'],
            $values['birth_date'],
            password_hash($values['password'], PASSWORD_DEFAULT),
            $fileName,
            (new DateTimeImmutable())->format(DATE_ATOM),
        );

        if (!move_uploaded_file($temporaryPath, $filePath)) {
            throw new RegistrationException('Không thể lưu ảnh tải lên.');
        }

        try {
            $this->students->save($student);
        } catch (DuplicateStudentException $exception) {
            $this->removeUploadedFile($filePath, $exception);
            $this->logger->warning('Student registration rejected because the email already exists.');
            throw new ValidationException(['email' => 'Email này đã được đăng ký.']);
        } catch (RegistrationException $exception) {
            $this->removeUploadedFile($filePath, $exception);
            $this->logger->error('Could not save the student registration.', ['exception' => $exception]);
            throw $exception;
        }

        $this->logger->info('Student registration saved.', ['student_id' => $student->id]);

        return $student;
    }

    /** @return list<Student> */
    public function all(): array
    {
        try {
            return $this->students->all();
        } catch (RegistrationException $exception) {
            $this->logger->error('Could not load student registrations.', ['exception' => $exception]);
            throw $exception;
        }
    }

    public function findByEmail(string $email): ?Student
    {
        try {
            return $this->students->findByEmail($email);
        } catch (RegistrationException $exception) {
            $this->logger->error('Could not find a student by email.', ['exception' => $exception]);
            throw $exception;
        }
    }

    public function findById(string $id): ?Student
    {
        foreach ($this->all() as $student) {
            if (hash_equals($student->id, $id)) {
                return $student;
            }
        }

        return null;
    }

    private function normalizeInput(array $input): array
    {
        return [
            'name' => trim(is_string($input['name'] ?? null) ? $input['name'] : ''),
            'email' => strtolower(trim(is_string($input['email'] ?? null) ? $input['email'] : '')),
            'phone' => trim(is_string($input['phone'] ?? null) ? $input['phone'] : ''),
            'birth_date' => trim(is_string($input['birth_date'] ?? null) ? $input['birth_date'] : ''),
            'password' => is_string($input['password'] ?? null) ? $input['password'] : '',
        ];
    }

    private function validateFields(array $values): array
    {
        $errors = [];
        $nameLength = mb_strlen($values['name'], 'UTF-8');

        if ($nameLength < 2 || $nameLength > 50) {
            $errors['name'] = 'Họ và tên phải có từ 2 đến 50 ký tự.';
        } elseif (preg_match("/^[\\p{L}\\p{M}]+(?:[ '-][\\p{L}\\p{M}]+)*$/u", $values['name']) !== 1) {
            $errors['name'] = 'Họ và tên chỉ được chứa chữ cái và dấu cách.';
        }

        if (filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Vui lòng nhập địa chỉ email hợp lệ.';
        }

        if (preg_match('/^(03|05|07|08|09)[0-9]{8}$/', $values['phone']) !== 1) {
            $errors['phone'] = 'Số điện thoại phải có 10 số và bắt đầu bằng 03, 05, 07, 08 hoặc 09.';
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

        return $errors;
    }

    private function validateUpload(array $upload): array
    {
        if (!isset($upload['error']) || !is_int($upload['error'])) {
            return [null, 'Tệp tải lên không hợp lệ.'];
        }

        if ($upload['error'] !== UPLOAD_ERR_OK) {
            $message = match ($upload['error']) {
                UPLOAD_ERR_NO_FILE => 'Vui lòng đính kèm ảnh CCCD hoặc thẻ sinh viên.',
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ảnh không được vượt quá 2MB.',
                default => 'Không thể tải ảnh lên. Vui lòng thử lại.',
            };

            return [null, $message];
        }

        $temporaryPath = $upload['tmp_name'] ?? null;
        if (!is_string($temporaryPath) || !is_uploaded_file($temporaryPath)) {
            return [null, 'Tệp tải lên không hợp lệ.'];
        }

        $size = filesize($temporaryPath);
        if (!is_int($size) || $size < 1 || $size > self::MAX_UPLOAD_SIZE) {
            return [null, 'Ảnh phải có dung lượng lớn hơn 0 và không vượt quá 2MB.'];
        }

        $fileInfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $fileInfo->file($temporaryPath);
        if (!is_string($mime) || !isset(self::MIME_EXTENSIONS[$mime])) {
            return [null, 'Chỉ chấp nhận ảnh JPEG, PNG hoặc WebP.'];
        }

        return [$mime, null];
    }

    private function removeUploadedFile(string $filePath, RegistrationException $cause): void
    {
        if (is_file($filePath) && !unlink($filePath)) {
            $this->logger->critical('Could not remove an uncommitted upload.', ['exception' => $cause]);
            throw new RegistrationException('Không thể dọn ảnh tải lên sau lỗi.', 0, $cause);
        }
    }
}
