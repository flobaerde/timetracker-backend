<?php

namespace App\Core;

use PDO;
use PDOException;

class Database
{
    private static ?PDO $instance = null;

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $config = require __DIR__ . '/../../config/config.php';
            $dbConfig = $config['database'];

            $host = $dbConfig['host'];
            $db   = $dbConfig['dbname'];
            $user = $dbConfig['user'];
            $pass = $dbConfig['password'];
            $charset = 'utf8mb4';

            $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$instance = new PDO($dsn, $user, $pass, $options);
                
                // Set timezone from config if available
                if (isset($config['timezone'])) {
                    $tz = new \DateTimeZone($config['timezone']);
                    $offset = $tz->getOffset(new \DateTime());
                    $offsetHours = sprintf('%+03d:%02d', $offset / 3600, abs($offset % 3600) / 60);
                    self::$instance->exec("SET time_zone = '$offsetHours'");
                }
            } catch (PDOException $e) {
                http_response_code(500);
                echo json_encode(['error' => 'Database connection failed']);
                exit;
            }
        }

        return self::$instance;
    }

    public static function reset(): void
    {
        self::$instance = null;
    }
}
