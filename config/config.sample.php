<?php

return [
    'database' => [
        'host' => 'localhost',
        'dbname' => 'timer_db',
        'user' => 'root',
        'password' => '',
    ],
    'jwt' => [
        // Verwende einen sicheren, zufälligen 256-Bit-Schlüssel.
        // Du kannst ihn mit dem Helper generieren: php __HELPERS__/generate_jwt_secret.php
        'secret' => 'YOUR_SUPER_SECRET_KEY_CHANGE_ME',
        'access_token_lifetime' => 3600, // 1 hour
        'refresh_token_lifetime' => 2592000, // 30 days
    ],
    'timezone' => 'Europe/Berlin',
    'smtp' => [
        'host' => 'smtp.example.com',
        'port' => 587,
        'username' => 'user@example.com',
        'password' => 'secret',
        'from_email' => 'noreply@example.com',
        'from_name' => 'Arbeitszeiterfassung',
        'encryption' => 'tls',
    ],
    'media_path' => __DIR__ . '/../storage',
    'password_history_days' => 90,
    'allow_registration' => true,
    'allow_password_reset' => true,
];
