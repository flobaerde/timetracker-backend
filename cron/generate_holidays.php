<?php

require_once __DIR__ . '/../vendor/autoload.php';

$config = require __DIR__ . '/../config/config.php';
if (isset($config['timezone'])) {
    date_default_timezone_set($config['timezone']);
}

use App\Services\HolidayService;

$service = new HolidayService();
$startYear = (int)($argv[1] ?? date('Y'));
$currentYear = (int)date('Y');

if ($startYear > $currentYear + 1) {
    echo "Das Startjahr darf nicht in der Zukunft (nach " . ($currentYear + 1) . ") liegen.\n";
    exit(1);
}

for ($year = $startYear; $year <= $currentYear + 1; $year++) {
    echo "Generiere Feiertage für $year...\n";
    $service->generateHolidaysForYear($year);
}

echo "Fertig.\n";
