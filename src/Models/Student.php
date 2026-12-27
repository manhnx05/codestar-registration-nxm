<?php
declare(strict_types=1);

namespace App\Models;

use UnexpectedValueException;

final class Student
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $email,
        public readonly string $phone,
        public readonly string $birthDate,
        public readonly string $passwordHash,
        public readonly string $attachment,
        public readonly string $createdAt,
    ) {
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'birth_date' => $this->birthDate,
            'password_hash' => $this->passwordHash,
            'attachment' => $this->attachment,
            'created_at' => $this->createdAt,
        ];
    }

    public static function fromArray(array $data): self
    {
        $fields = [
            'id' => 'id',
            'name' => 'name',
            'email' => 'email',
            'phone' => 'phone',
            'birth_date' => 'birthDate',
            'password_hash' => 'passwordHash',
            'attachment' => 'attachment',
            'created_at' => 'createdAt',
        ];
        $values = [];

        foreach ($fields as $key => $property) {
            if (!isset($data[$key]) || !is_string($data[$key])) {
                throw new UnexpectedValueException('Invalid student field: ' . $key);
            }
            $values[$property] = $data[$key];
        }

        return new self(
            $values['id'],
            $values['name'],
            $values['email'],
            $values['phone'],
            $values['birthDate'],
            $values['passwordHash'],
            $values['attachment'],
            $values['createdAt'],
        );
    }
}
