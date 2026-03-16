<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class UserState
{
    public static function findByUser(int $userId): array
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM user_states WHERE user_id = ? ORDER BY valid_from ASC");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public static function create(array $data): int|bool
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("INSERT INTO user_states (user_id, county, valid_from, valid_to) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([
            $data['user_id'],
            $data['county'],
            $data['valid_from'],
            $data['valid_to'] ?? null
        ])) {
            return (int)$db->lastInsertId();
        }
        return false;
    }
}
