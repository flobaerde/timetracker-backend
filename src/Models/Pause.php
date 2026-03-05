<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class Pause
{
    public static function all(): array
    {
        $db = Database::getConnection();
        $stmt = $db->query("SELECT * FROM pauses");
        return $stmt->fetchAll();
    }

    public static function find(int $id): array|bool
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM pauses WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public static function findByWorkTime(int $workTimeId): array
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM pauses WHERE work_time_id = ?");
        $stmt->execute([$workTimeId]);
        return $stmt->fetchAll();
    }

    public static function create(array $data): int|bool
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("INSERT INTO pauses (work_time_id, start_time, end_time) VALUES (?, ?, ?)");
        if ($stmt->execute([
            $data['work_time_id'],
            $data['start_time'],
            $data['end_time'] ?? null
        ])) {
            return (int)$db->lastInsertId();
        }
        return false;
    }

    public static function update(int $id, array $data): bool
    {
        $db = Database::getConnection();
        $fields = [];
        $params = [];
        foreach ($data as $key => $value) {
            $fields[] = "$key = ?";
            $params[] = $value;
        }
        $params[] = $id;
        $stmt = $db->prepare("UPDATE pauses SET " . implode(', ', $fields) . " WHERE id = ?");
        return $stmt->execute($params);
    }

    public static function delete(int $id): bool
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("DELETE FROM pauses WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
