<?php

use App\Core\Database;

require_once __DIR__ . '/../vendor/autoload.php';

/**
 * Import Helper Script
 * 
 * Usage: php __HELPERS__/import_data.php --type=locations --file=path/to/file.csv
 */

// Basic CLI Argument Handling
$options = getopt("", ["type:", "file:", "user_id:"]);

if (!isset($options['type']) || !isset($options['file'])) {
    echo "Usage: php __HELPERS__/import_data.php --type=<type> --file=<file.csv> [--user_id=<id>]\n";
    echo "Available types: locations, noworkingdays, worktimes, pauses\n";
    exit(1);
}

$type = $options['type'];
$file = $options['file'];
$user_id = $options['user_id'] ?? null;

if (!file_exists($file)) {
    echo "Error: File '$file' not found.\n";
    exit(1);
}

// Map types to importers
$importers = [
    'locations' => 'importLocations',
    'noworkingdays' => 'importNoWorkingDays',
    'worktimes' => 'importWorkTimes',
    'pauses' => 'importPauses'
];

if (!isset($importers[$type])) {
    echo "Error: Unknown import type '$type'. Available types: " . implode(', ', array_keys($importers)) . "\n";
    exit(1);
}

$importerFunc = $importers[$type];
try {
    if ($type === 'noworkingdays' || $type === 'worktimes' || $type === 'pauses') {
        $count = $importerFunc($file, $user_id);
    } else {
        $count = $importerFunc($file);
    }
    echo "Successfully imported $count records of type '$type'.\n";
} catch (Exception $e) {
    echo "Error during import: " . $e->getMessage() . "\n";
    exit(1);
}

/**
 * Imports locations from CSV
 * name -> location_name
 * type -> location_icon
 */
function importLocations(string $filePath): int
{
    $db = Database::getConnection();
    $handle = fopen($filePath, 'r');
    if ($handle === false) {
        throw new Exception("Could not open file '$filePath'");
    }

    // Read header
    $headers = fgetcsv($handle);
    if ($headers === false) {
        fclose($handle);
        throw new Exception("Empty CSV file");
    }

    // Map headers to indices
    $headerMap = array_flip($headers);
    if (!isset($headerMap['name']) || !isset($headerMap['type'])) {
        fclose($handle);
        throw new Exception("CSV must contain 'name' and 'type' columns");
    }

    $stmt = $db->prepare("INSERT INTO locations (location_name, location_icon, is_homeoffice) VALUES (:name, :icon, :is_homeoffice) ON DUPLICATE KEY UPDATE location_icon = VALUES(location_icon), is_homeoffice = VALUES(is_homeoffice)");

    $count = 0;
    while (($data = fgetcsv($handle)) !== false) {
        $name = $data[$headerMap['name']];
        $icon = $data[$headerMap['type']];
        $isHomeoffice = ($icon === 'homeoffice') ? 1 : 0;

        if (empty($name)) continue;

        $stmt->execute([
            ':name' => $name,
            ':icon' => $icon,
            ':is_homeoffice' => $isHomeoffice
        ]);
        $count++;
    }

    fclose($handle);
    return $count;
}

/**
 * Imports noworkingdays from CSV
 * start_date -> noworkingdays.start_date
 * end_date -> noworkingdays.end_date
 * type -> noworkingdays.type
 */
function importNoWorkingDays(string $filePath, ?string $userId): int
{
    if (!$userId) {
        throw new Exception("Parameter --user_id is required for type 'noworkingdays'");
    }

    $db = Database::getConnection();
    $handle = fopen($filePath, 'r');
    if ($handle === false) {
        throw new Exception("Could not open file '$filePath'");
    }

    // Read header
    $headers = fgetcsv($handle);
    if ($headers === false) {
        fclose($handle);
        throw new Exception("Empty CSV file");
    }

    // Map headers to indices
    $headerMap = array_flip($headers);
    if (!isset($headerMap['start_date']) || !isset($headerMap['type'])) {
        fclose($handle);
        throw new Exception("CSV must contain at least 'start_date' and 'type' columns");
    }

    $stmt = $db->prepare("INSERT INTO noworkingdays (user_id, start_date, end_date, type) VALUES (:user_id, :start_date, :end_date, :type)");

    $count = 0;
    while (($data = fgetcsv($handle)) !== false) {
        $startDate = $data[$headerMap['start_date']];
        $type = $data[$headerMap['type']];
        $endDate = isset($headerMap['end_date']) ? $data[$headerMap['end_date']] : null;

        // Clean up NULL strings from CSV
        if ($endDate === 'NULL' || $endDate === '') {
            $endDate = null;
        }

        if (empty($startDate) || empty($type)) continue;

        $stmt->execute([
            ':user_id' => $userId,
            ':start_date' => $startDate,
            ':end_date' => $endDate,
            ':type' => $type
        ]);
        $count++;
    }

    fclose($handle);
    return $count;
}

/**
 * Imports work_times from CSV
 * day + start_time -> work_times.start_time
 * day + end_time -> work_times.end_time
 * location -> work_times.location_id (via lookup in locations table)
 */
function importWorkTimes(string $filePath, ?string $userId): int
{
    if (!$userId) {
        throw new Exception("Parameter --user_id is required for type 'worktimes'");
    }

    $config = require __DIR__ . '/../config/config.php';
    $timezoneStr = $config['timezone'] ?? 'Europe/Berlin';
    $timezone = new DateTimeZone($timezoneStr);

    $db = Database::getConnection();
    
    // Cache locations for faster lookup
    $locStmt = $db->query("SELECT id, location_name FROM locations");
    $locations = $locStmt->fetchAll(PDO::FETCH_KEY_PAIR);

    $handle = fopen($filePath, 'r');
    if ($handle === false) {
        throw new Exception("Could not open file '$filePath'");
    }

    $headers = fgetcsv($handle);
    if ($headers === false) {
        fclose($handle);
        throw new Exception("Empty CSV file");
    }

    $headerMap = array_flip($headers);
    $required = ['day', 'start_time', 'end_time', 'location'];
    foreach ($required as $req) {
        if (!isset($headerMap[$req])) {
            fclose($handle);
            throw new Exception("CSV must contain '$req' column");
        }
    }

    $stmt = $db->prepare("INSERT INTO work_times (user_id, location_id, start_time, end_time) VALUES (:user_id, :location_id, :start_time, :end_time)");

    $count = 0;
    while (($data = fgetcsv($handle)) !== false) {
        $day = $data[$headerMap['day']];
        $startTimeStr = $data[$headerMap['start_time']];
        $endTimeStr = $data[$headerMap['end_time']];
        $locationName = $data[$headerMap['location']];

        if (empty($day) || empty($startTimeStr)) continue;

        // DateTime handling with timezone
        $startDt = DateTime::createFromFormat('Y-m-d H:i:s', "$day $startTimeStr", $timezone);
        $endDt = null;
        if (!empty($endTimeStr) && $endTimeStr !== 'NULL') {
            $endDt = DateTime::createFromFormat('Y-m-d H:i:s', "$day $endTimeStr", $timezone);
            
            // Handle day wrap (e.g. 08:45 to 00:32)
            if ($endDt && $startDt && $endDt < $startDt) {
                $endDt->modify('+1 day');
            }
        }

        // Location lookup
        $locationId = 1;
        if (!empty($locationName) && $locationName !== 'NULL') {
            foreach ($locations as $id => $name) {
                if (stripos((string)$name, (string)$locationName) !== false) {
                    $locationId = $id;
                    break;
                }
            }
        }

        $stmt->execute([
            ':user_id' => $userId,
            ':location_id' => $locationId,
            ':start_time' => $startDt ? $startDt->format('Y-m-d H:i:s') : null,
            ':end_time' => $endDt ? $endDt->format('Y-m-d H:i:s') : null
        ]);
        $count++;
    }

    fclose($handle);
    return $count;
}

/**
 * Imports pauses from CSV
 * day + start_time -> pauses.start_time
 * day + end_time -> pauses.end_time
 * Find matching work_times.id for work_time_id
 */
function importPauses(string $filePath, ?string $userId): int
{
    if (!$userId) {
        throw new Exception("Parameter --user_id is required for type 'pauses'");
    }

    $config = require __DIR__ . '/../config/config.php';
    $timezoneStr = $config['timezone'] ?? 'Europe/Berlin';
    $timezone = new DateTimeZone($timezoneStr);

    $db = Database::getConnection();

    $handle = fopen($filePath, 'r');
    if ($handle === false) {
        throw new Exception("Could not open file '$filePath'");
    }

    $headers = fgetcsv($handle);
    if ($headers === false) {
        fclose($handle);
        throw new Exception("Empty CSV file");
    }

    $headerMap = array_flip($headers);
    $required = ['day', 'start_time', 'end_time'];
    foreach ($required as $req) {
        if (!isset($headerMap[$req])) {
            fclose($handle);
            throw new Exception("CSV must contain '$req' column");
        }
    }

    $findWorkTimeStmt = $db->prepare("
        SELECT id 
        FROM work_times 
        WHERE user_id = :user_id 
          AND start_time <= :pause_start 
          AND end_time >= :pause_end
    ");

    $insertPauseStmt = $db->prepare("
        INSERT INTO pauses (work_time_id, start_time, end_time) 
        VALUES (:work_time_id, :start_time, :end_time)
    ");

    $count = 0;
    $line = 1;
    while (($data = fgetcsv($handle)) !== false) {
        $line++;
        $day = $data[$headerMap['day']];
        $startTimeStr = $data[$headerMap['start_time']];
        $endTimeStr = $data[$headerMap['end_time']];

        if (empty($day) || empty($startTimeStr) || empty($endTimeStr)) continue;

        $startDt = DateTime::createFromFormat('Y-m-d H:i:s', "$day $startTimeStr", $timezone);
        $endDt = DateTime::createFromFormat('Y-m-d H:i:s', "$day $endTimeStr", $timezone);

        if ($endDt && $startDt && $endDt < $startDt) {
            $endDt->modify('+1 day');
        }

        $pauseStart = $startDt->format('Y-m-d H:i:s');
        $pauseEnd = $endDt->format('Y-m-d H:i:s');

        // Find matching work_time
        $findWorkTimeStmt->execute([
            ':user_id' => $userId,
            ':pause_start' => $pauseStart,
            ':pause_end' => $pauseEnd
        ]);

        $workTimeIds = $findWorkTimeStmt->fetchAll(PDO::FETCH_COLUMN);

        if (empty($workTimeIds)) {
            echo "Warning (Line $line): No matching work_time found for pause $pauseStart - $pauseEnd (User: $userId)\n";
            continue;
        }

        if (count($workTimeIds) > 1) {
            echo "Warning (Line $line): Multiple work_times (" . implode(',', $workTimeIds) . ") found for pause $pauseStart - $pauseEnd\n";
            continue;
        }

        $workTimeId = $workTimeIds[0];

        $insertPauseStmt->execute([
            ':work_time_id' => $workTimeId,
            ':start_time' => $pauseStart,
            ':end_time' => $pauseEnd
        ]);
        $count++;
    }

    fclose($handle);
    return $count;
}
