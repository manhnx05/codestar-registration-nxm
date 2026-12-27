<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Exceptions\DuplicateStudentException;
use App\Models\Student;

interface StudentRepository
{
    /** @return list<Student> */
    public function all(): array;

    public function findByEmail(string $email): ?Student;

    /** @throws DuplicateStudentException */
    public function save(Student $student): void;
}
