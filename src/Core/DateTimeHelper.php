<?php

namespace App\Core;

use DateTime;
use DateTimeZone;
use Exception;

class DateTimeHelper
{
    private static ?string $configTimezone = null;

    /**
     * Setzt die konfigurierte Zeitzone.
     */
    private static function getConfigTimezone(): string
    {
        if (self::$configTimezone === null) {
            $config = require __DIR__ . '/../../config/config.php';
            self::$configTimezone = $config['timezone'] ?? 'UTC';
        }
        return self::$configTimezone;
    }

    /**
     * Formatiert einen Zeitstempel für die Datenbank (lokale Zeitzone).
     * Unterstützt verschiedene Formate wie:
     * - 2026-02-20T08:47:53Z
     * - 2026-02-20T08:47:53.160+00:00
     * - 2026-02-20 08:47:53 UTC
     * - 2026-02-20 08:47 (fehlende Sekunden -> 00)
     * 
     * @param string $inputTime
     * @return string|null Formatiert als 'Y-m-d H:i:s' oder null bei Fehler
     */
    public static function formatForDatabase(string $inputTime): ?string
    {
        try {
            $localTz = new DateTimeZone(self::getConfigTimezone());
            
            // Vorbehandlung: Fehlende Sekunden ergänzen (z.B. "2026-02-20 08:47")
            // Wir prüfen auf das Format YYYY-MM-DD HH:MM
            if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $inputTime)) {
                $inputTime .= ':00';
            }

            // DateTime Objekt erstellen
            // Wenn eine Zeitzone im String enthalten ist, wird diese von DateTime automatisch erkannt.
            
            // Um festzustellen, ob eine Zeitzone angegeben wurde, prüfen wir den Input-String.
            // Suche nach Z, +, -, oder Buchstabencodes am Ende.
            $hasTimezone = preg_match('/(Z|[+-]\d{2}(:?\d{2})?|[A-Z]{3,})$/i', $inputTime);
            
            if (!$hasTimezone) {
                $date = new DateTime($inputTime, $localTz);
            } else {
                $date = new DateTime($inputTime);
            }

            // Millisekunden runden (auf ganze Sekunden)
            // DateTime::format('u') gibt Mikrosekunden zurück.
            $microseconds = (int)$date->format('u');
            if ($microseconds >= 500000) {
                $date->modify('+1 second');
            }
            
            // In die lokale Zeitzone konvertieren (falls sie es noch nicht ist)
            $date->setTimezone($localTz);

            return $date->format('Y-m-d H:i:s');
        } catch (Exception $e) {
            return null;
        }
    }
}
