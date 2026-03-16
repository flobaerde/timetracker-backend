<?php

namespace App\Repositories;

use App\Core\Database;
use App\Entities\WorkTimeEntity;
use PDO;

class WorkTimeRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function findByUser(int $userId, ?int $sinceHours = null): array
    {
        $query = "SELECT wt.*, l.location_name, l.location_icon,
                    (SELECT COUNT(*) FROM pauses p WHERE p.work_time_id = wt.id) as pause_count,
                    (SELECT SUM(TIMESTAMPDIFF(SECOND, p.start_time, IFNULL(p.end_time, p.start_time))) FROM pauses p WHERE p.work_time_id = wt.id) as pause_duration_seconds
                  FROM work_times wt
                  LEFT JOIN locations l ON wt.location_id = l.id
                  WHERE wt.user_id = ?";
        
        $params = [$userId];
        if ($sinceHours !== null) {
            $query .= " AND wt.start_time >= DATE_SUB(NOW(), INTERVAL ? HOUR)";
            $params[] = $sinceHours;
        }
        $query .= " ORDER BY wt.start_time DESC";

        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        $results = $stmt->fetchAll();

        return array_map(fn($row) => WorkTimeEntity::fromArray($row), $results);
    }

    public function findById(int $id): ?WorkTimeEntity
    {
        $stmt = $this->db->prepare("SELECT * FROM work_times WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? WorkTimeEntity::fromArray($row) : null;
    }

    public function create(array $data): int|bool
    {
        $stmt = $this->db->prepare("INSERT INTO work_times (user_id, location_id, start_time, end_time) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([
            $data['user_id'],
            $data['location_id'],
            $data['start_time'],
            $data['end_time'] ?? null
        ])) {
            return (int)$this->db->lastInsertId();
        }
        return false;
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
        $stmt = $this->db->prepare("UPDATE work_times SET " . implode(', ', $fields) . " WHERE id = ?");
        return $stmt->execute($params);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM work_times WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
