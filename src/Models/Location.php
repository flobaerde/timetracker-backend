<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class Location
{
    public static function all(): array
    {
        $db = Database::getConnection();
        $stmt = $db->query("SELECT * FROM locations");
        $locations = $stmt->fetchAll();
        
        return array_map(function($location) {
            $location['deleted'] = (bool)$location['deleted'];
            return $location;
        }, $locations);
    }
}
