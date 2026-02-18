<?php
try {
    $bytes = random_bytes(32); // 256 bits
    $secret = bin2hex($bytes);
    echo "Dein neuer JWT Secret (Hex-Format, 256-Bit):" . PHP_EOL;
    echo $secret . PHP_EOL;
    echo PHP_EOL . "Alternativ (Base64-Format):" . PHP_EOL;
    echo base64_encode($bytes) . PHP_EOL;
} catch (Exception $e) {
    echo "Fehler beim Generieren des Secrets: " . $e->getMessage() . PHP_EOL;
}
