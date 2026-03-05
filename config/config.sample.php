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
];
