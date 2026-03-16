<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class NoWorkingDay
{
    public static function findByUser(int $userId, ?int $year = null): array
    {
        $db = Database::getConnection();
        $query = "SELECT * FROM noworkingdays WHERE user_id = ?";
        $params = [$userId];

        if ($year !== null) {
            $query .= " AND (YEAR(start_date) = ? OR (end_date IS NOT NULL AND YEAR(end_date) = ?))";
            $params[] = $year;
            $params[] = $year;
        }

        $query .= " ORDER BY start_date DESC";
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function getYearsWithData(int $userId): array
    {
        $db = Database::getConnection();
        
        // Find years from noworkingdays and work_times
        $query = "SELECT DISTINCT YEAR(start_date) as year FROM noworkingdays WHERE user_id = ?
                  UNION
                  SELECT DISTINCT YEAR(start_time) as year FROM work_times WHERE user_id = ?
                  ORDER BY year DESC";
        
        $stmt = $db->prepare($query);
        $stmt->execute([$userId, $userId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public static function find(int $id): array|bool
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM noworkingdays WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public static function create(array $data): int|bool
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("INSERT INTO noworkingdays (user_id, start_date, end_date, type) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([
            $data['user_id'],
            $data['start_date'],
            $data['end_date'] ?? null,
            $data['type']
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
            $fields[] = "`$key` = ?";
            $params[] = $value;
        }
        $params[] = $id;
        $stmt = $db->prepare("UPDATE noworkingdays SET " . implode(', ', $fields) . " WHERE id = ?");
        return $stmt->execute($params);
    }

    public static function delete(int $id): bool
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("DELETE FROM noworkingdays WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public static function hasOverlap(int $userId, string $startDate, ?string $endDate, ?int $excludeId = null): bool
    {
        $db = Database::getConnection();
        
        // If endDate is not set, we treat it as a single day event (endDate = startDate)
        $effectiveEndDate = $endDate ?: $startDate;
        
        // 1. Check against other personal no-working days
        $query = "SELECT COUNT(*) FROM noworkingdays 
                  WHERE user_id = ? 
                  AND start_date <= ? 
                  AND IFNULL(end_date, start_date) >= ?";
        
        $params = [$userId, $effectiveEndDate, $startDate];
        
        if ($excludeId) {
            $query .= " AND id != ?";
            $params[] = $excludeId;
        }
        
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn() > 0;
    }
}
