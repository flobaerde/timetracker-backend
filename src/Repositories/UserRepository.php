<?php

namespace App\Repositories;

use App\Core\Database;
use App\Entities\UserEntity;
use PDO;

class UserRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function findAll(): array
    {
        $stmt = $this->db->query("SELECT * FROM users WHERE deleted = 0");
        $users = $stmt->fetchAll();
        
        return array_map(fn($user) => UserEntity::fromArray($user), $users);
    }

    public function findById(int $id): ?UserEntity
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = ? AND deleted = 0");
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        
        return $user ? UserEntity::fromArray($user) : null;
    }

    public function findByEmailOrUsername(string $identifier): ?UserEntity
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE (email = ? OR username = ?) AND deleted = 0");
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch();
        
        return $user ? UserEntity::fromArray($user) : null;
    }

    public function update(int $id, array $data): bool
    {
        $fields = [];
        $params = [];
        foreach ($data as $key => $value) {
            $fields[] = "$key = ?";
            $params[] = $value;
        }
        $params[] = $id;
        
        $stmt = $this->db->prepare("UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?");
        return $stmt->execute($params);
    }

    public function storePasswordResetToken(int $userId, string $tokenHash, string $expiresAt): bool
    {
        $stmt = $this->db->prepare("INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)");
        return $stmt->execute([$userId, $tokenHash, $expiresAt]);
    }

    public function findUserByResetToken(string $tokenHash): ?UserEntity
    {
        $stmt = $this->db->prepare("
            SELECT u.* FROM users u
            JOIN password_resets pr ON u.id = pr.user_id
            WHERE pr.token_hash = ? AND pr.expires_at > NOW() AND u.deleted = 0
        ");
        $stmt->execute([$tokenHash]);
        $user = $stmt->fetch();
        
        return $user ? UserEntity::fromArray($user) : null;
    }

    public function deletePasswordResetTokens(int $userId): bool
    {
        $stmt = $this->db->prepare("DELETE FROM password_resets WHERE user_id = ?");
        return $stmt->execute([$userId]);
    }

    public function updatePassword(int $userId, string $passwordHash): bool
    {
        $stmt = $this->db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        return $stmt->execute([$passwordHash, $userId]);
    }
}
