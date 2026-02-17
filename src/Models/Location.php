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
        return $stmt->fetchAll();
    }
}
