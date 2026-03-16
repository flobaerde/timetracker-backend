<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class WorkTime
{
    public static function all(?int $sinceHours = null): array
    {
        $db = Database::getConnection();
        $query = "SELECT * FROM work_times";
        $params = [];

        if ($sinceHours !== null) {
            $query .= " WHERE start_time >= DATE_SUB(NOW(), INTERVAL ? HOUR)";
            $params[] = $sinceHours;
        }

        $stmt = $db->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function find(int $id): array|bool
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM work_times WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public static function findByUser(int $userId, ?int $sinceHours = null): array
    {
        $db = Database::getConnection();
        $query = "SELECT * FROM work_times WHERE user_id = ?";
        $params = [$userId];

        if ($sinceHours !== null) {
            $query .= " AND start_time >= DATE_SUB(NOW(), INTERVAL ? HOUR)";
            $params[] = $sinceHours;
        }

        $stmt = $db->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function getFullHistoryByUser(int $userId, ?int $year = null): array
    {
        $db = Database::getConnection();
        $query = "SELECT 
                    wt.id, 
                    wt.start_time, 
                    wt.end_time, 
                    l.location_icon, 
                    l.location_name,
                    (SELECT COUNT(*) FROM pauses p WHERE p.work_time_id = wt.id) as pause_count,
                    (SELECT SUM(TIMESTAMPDIFF(SECOND, p.start_time, IFNULL(p.end_time, p.start_time))) FROM pauses p WHERE p.work_time_id = wt.id) as pause_duration_seconds
                  FROM work_times wt
                  LEFT JOIN locations l ON wt.location_id = l.id
                  WHERE wt.user_id = ?";
        
        $params = [$userId];
        
        if ($year !== null) {
            $query .= " AND YEAR(wt.start_time) = ?";
            $params[] = $year;
        }

        $query .= " ORDER BY wt.start_time DESC";

        $stmt = $db->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function create(array $data): int|bool
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("INSERT INTO work_times (user_id, location_id, start_time, end_time) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([
            $data['user_id'],
            $data['location_id'],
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
        $stmt = $db->prepare("UPDATE work_times SET " . implode(', ', $fields) . " WHERE id = ?");
        return $stmt->execute($params);
    }

    public static function delete(int $id): bool
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("DELETE FROM work_times WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
