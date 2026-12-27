<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Exceptions\DuplicateStudentException;
use App\Exceptions\RegistrationException;
use App\Models\Student;
use JsonException;
use UnexpectedValueException;

final class JsonStudentRepository implements StudentRepository
{
    private string $lockFile;

    public function __construct(private readonly string $dataFile)
    {
        $this->lockFile = dirname($dataFile) . DIRECTORY_SEPARATOR . 'students.lock';
    }

    public function all(): array
    {
        $this->ensureDataFile();
        $lock = $this->lock(LOCK_SH);

        try {
            return $this->readStudents();
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    public function findByEmail(string $email): ?Student
    {
        foreach ($this->all() as $student) {
            if (strcasecmp($student->email, $email) === 0) {
                return $student;
            }
        }

        return null;
    }

    public function save(Student $student): void
    {
        $this->ensureDataFile();
        $lock = $this->lock(LOCK_EX);

        try {
            $students = $this->readStudents();
            foreach ($students as $existingStudent) {
                if (strcasecmp($existingStudent->email, $student->email) === 0) {
                    throw new DuplicateStudentException('Email đã được đăng ký.');
                }
            }

            $students[] = $student;
            $this->writeStudents($students);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private function ensureDataFile(): void
    {
        $directory = dirname($this->dataFile);
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new RegistrationException('Không thể tạo thư mục dữ liệu.');
        }

        $lock = $this->lock(LOCK_EX);
        try {
            if (!is_file($this->dataFile) && file_put_contents($this->dataFile, '[]', LOCK_EX) === false) {
                throw new RegistrationException('Không thể khởi tạo file dữ liệu.');
            }
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private function lock(int $mode): mixed
    {
        $handle = fopen($this->lockFile, 'c');
        if ($handle === false) {
            throw new RegistrationException('Không thể mở khóa file dữ liệu.');
        }

        if (!flock($handle, $mode)) {
            fclose($handle);
            throw new RegistrationException('Không thể khóa file dữ liệu.');
        }

        return $handle;
    }

    /** @return list<Student> */
    private function readStudents(): array
    {
        $json = file_get_contents($this->dataFile);
        if ($json === false) {
            throw new RegistrationException('Không thể đọc dữ liệu học viên.');
        }

        try {
            $records = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RegistrationException('File dữ liệu JSON không hợp lệ.', 0, $exception);
        }

        if (!is_array($records)) {
            throw new RegistrationException('Dữ liệu học viên phải là một JSON array.');
        }

        $students = [];
        foreach ($records as $record) {
            if (!is_array($record)) {
                throw new RegistrationException('Bản ghi học viên không hợp lệ.');
            }

            try {
                $students[] = Student::fromArray($record);
            } catch (UnexpectedValueException $exception) {
                throw new RegistrationException('Bản ghi học viên không hợp lệ.', 0, $exception);
            }
        }

        return $students;
    }

    /** @param list<Student> $students */
    private function writeStudents(array $students): void
    {
        try {
            $json = json_encode(
                array_map(static fn (Student $student): array => $student->toArray(), $students),
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            );
        } catch (JsonException $exception) {
            throw new RegistrationException('Không thể chuyển dữ liệu sang JSON.', 0, $exception);
        }

        if (file_put_contents($this->dataFile, $json, LOCK_EX) === false) {
            throw new RegistrationException('Không thể lưu dữ liệu học viên.');
        }
    }
}
