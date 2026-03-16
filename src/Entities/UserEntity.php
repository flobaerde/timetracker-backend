<?php

namespace App\Entities;

use App\Enums\UserRole;
use DateTimeImmutable;

class UserEntity
{
    public function __construct(
        public readonly int $id,
        public readonly string $username,
        public readonly ?string $firstName = null,
        public readonly ?string $lastName = null,
        public readonly bool $deleted = false,
        public readonly ?UserRole $role = UserRole::USER,
        public readonly ?string $passwordHash = null,
        public readonly bool $isActive = true,
        public readonly bool $isApproved = false,
        public readonly bool $twoFactorEnabled = false,
        public readonly ?string $twoFactorSecret = null,
        public readonly ?string $avatarPath = null,
        public readonly ?string $email = null,
        public readonly ?DateTimeImmutable $createdAt = null,
        public readonly ?DateTimeImmutable $updatedAt = null
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: (int)$data['id'],
            username: $data['username'],
            firstName: $data['first_name'] ?? null,
            lastName: $data['last_name'] ?? null,
            deleted: (bool)($data['deleted'] ?? false),
            role: isset($data['role']) ? UserRole::tryFrom($data['role']) : UserRole::USER,
            passwordHash: $data['password_hash'] ?? null,
            isActive: (bool)($data['is_active'] ?? true),
            isApproved: (bool)($data['is_approved'] ?? false),
            twoFactorEnabled: (bool)($data['two_factor_enabled'] ?? false),
            twoFactorSecret: $data['two_factor_secret'] ?? null,
            avatarPath: $data['avatar_path'] ?? null,
            email: $data['email'] ?? null,
            createdAt: isset($data['created_at']) ? new DateTimeImmutable($data['created_at']) : null,
            updatedAt: isset($data['updated_at']) ? new DateTimeImmutable($data['updated_at']) : null
        );
    }

    public function toArray(bool $includeSensitive = false): array
    {
        $data = [
            'id' => $this->id,
            'username' => $this->username,
            'first_name' => $this->firstName,
            'last_name' => $this->lastName,
            'deleted' => $this->deleted,
            'role' => $this->role?->value,
            'is_active' => $this->isActive,
            'is_approved' => $this->isApproved,
            'two_factor_enabled' => $this->twoFactorEnabled,
            'avatar_path' => $this->avatarPath,
            'email' => $this->email,
            'created_at' => $this->createdAt?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updatedAt?->format('Y-m-d H:i:s'),
        ];

        if ($includeSensitive) {
            $data['password_hash'] = $this->passwordHash;
            $data['two_factor_secret'] = $this->twoFactorSecret;
        }

        return $data;
    }
}
