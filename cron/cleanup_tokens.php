<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Database;

$db = Database::getConnection();

try {
    $stmt = $db->prepare("DELETE FROM refresh_tokens WHERE expires_at < NOW()");
    $stmt->execute();
    
    $count = $stmt->rowCount();
    echo date('Y-m-d H:i:s') . " - Deleted $count expired refresh tokens.\n";
} catch (Exception $e) {
    echo date('Y-m-d H:i:s') . " - Error: " . $e->getMessage() . "\n";
}

try {
    $stmt = $db->prepare("DELETE FROM password_resets WHERE expires_at < NOW()");
    $stmt->execute();

    $count = $stmt->rowCount();
    echo date('Y-m-d H:i:s') . " - Deleted $count expired password reset tokens.\n";
} catch (Exception $e) {
    echo date('Y-m-d H:i:s') . " - Error: " . $e->getMessage() . "\n";
}