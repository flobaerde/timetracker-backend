<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class User
{
    public static function all(): array
    {
        $db = Database::getConnection();
        $stmt = $db->query("SELECT id, username, first_name, last_name, deleted FROM users");
        $users = $stmt->fetchAll();
        
        return array_map(function($user) {
            $user['deleted'] = (bool)$user['deleted'];
            return $user;
        }, $users);
    }
}
