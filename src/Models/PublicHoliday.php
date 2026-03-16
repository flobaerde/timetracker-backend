<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class PublicHoliday
{
    public static function create(array $data): bool
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("INSERT INTO public_holidays (date, county, name) VALUES (?, ?, ?)");
        return $stmt->execute([
            $data['date'],
            $data['county'],
            $data['name']
        ]);
    }

    public static function clearYear(int $year): bool
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("DELETE FROM public_holidays WHERE YEAR(date) = ?");
        return $stmt->execute([$year]);
    }

    public static function findForUser(int $userId, ?int $year = null, ?string $startDate = null, ?string $endDate = null): array
    {
        $db = Database::getConnection();
        
        $query = "SELECT ph.* 
                  FROM public_holidays ph
                  JOIN user_states us ON (ph.county = us.county OR ph.county = 'ALL')
                  WHERE us.user_id = ? 
                  AND ph.date >= us.valid_from 
                  AND (us.valid_to IS NULL OR ph.date <= us.valid_to)";
        
        $params = [$userId];
        
        if ($year !== null) {
            $query .= " AND YEAR(ph.date) = ?";
            $params[] = $year;
        }

        if ($startDate) {
            $query .= " AND ph.date >= ?";
            $params[] = $startDate;
        }
        
        if ($endDate) {
            $query .= " AND ph.date <= ?";
            $params[] = $endDate;
        }
        
        $query .= " ORDER BY ph.date ASC";
        
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
