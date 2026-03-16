<?php

namespace App\Repositories;

use App\Core\Database;
use App\Entities\PauseEntity;
use PDO;

class PauseRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function findByWorkTime(int $workTimeId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM pauses WHERE work_time_id = ? ORDER BY start_time ASC");
        $stmt->execute([$workTimeId]);
        $results = $stmt->fetchAll();
        return array_map(fn($row) => PauseEntity::fromArray($row), $results);
    }

    public function findById(int $id): ?PauseEntity
    {
        $stmt = $this->db->prepare("SELECT * FROM pauses WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? PauseEntity::fromArray($row) : null;
    }

    public function create(array $data): int|bool
    {
        $stmt = $this->db->prepare("INSERT INTO pauses (work_time_id, start_time, end_time) VALUES (?, ?, ?)");
        if ($stmt->execute([
            $data['work_time_id'],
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
        $stmt = $this->db->prepare("UPDATE pauses SET " . implode(', ', $fields) . " WHERE id = ?");
        return $stmt->execute($params);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM pauses WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
