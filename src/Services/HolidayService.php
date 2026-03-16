<?php

namespace App\Services;

use App\Models\PublicHoliday;

class HolidayService
{
    private array $counties = ['BW', 'BY', 'BE', 'BB', 'HB', 'HH', 'HE', 'MV', 'NI', 'NW', 'RP', 'SL', 'SN', 'ST', 'SH', 'TH'];

    public function generateHolidaysForYear(int $year): void
    {
        PublicHoliday::clearYear($year);

        // Bundeseinheitliche Feiertage
        $this->saveHoliday($year, '0101', 'ALL', 'Neujahr');
        $this->saveHoliday($year, '0501', 'ALL', 'Tag der Arbeit');
        $this->saveHoliday($year, '1003', 'ALL', 'Tag der Deutschen Einheit');
        $this->saveHoliday($year, '1225', 'ALL', '1. Weihnachtsfeiertag');
        $this->saveHoliday($year, '1226', 'ALL', '2. Weihnachtsfeiertag');

        // Zusätzliche wichtige Tage (Heiligabend, Silvester)
        $this->saveHoliday($year, '1224', 'ALL', 'Heiligabend');
        $this->saveHoliday($year, '1231', 'ALL', 'Silvester');

        // Bewegliche Feiertage (Bundeseinheitlich)
        $easter = easter_date($year);
        $this->saveHolidayByDate($year, strtotime('-2 day', $easter), 'ALL', 'Karfreitag');
        $this->saveHolidayByDate($year, $easter, 'ALL', 'Ostersonntag');
        $this->saveHolidayByDate($year, strtotime('+1 day', $easter), 'ALL', 'Ostermontag');
        $this->saveHolidayByDate($year, strtotime('+39 day', $easter), 'ALL', 'Christi Himmelfahrt');
        $this->saveHolidayByDate($year, strtotime('+49 day', $easter), 'ALL', 'Pfingstsonntag');
        $this->saveHolidayByDate($year, strtotime('+50 day', $easter), 'ALL', 'Pfingstmontag');

        // Regionale Feiertage
        foreach ($this->counties as $county) {
            // Heilige Drei Könige
            if (in_array($county, ['BW', 'BY', 'ST'])) {
                $this->saveHoliday($year, '0106', $county, 'Heilige Drei Könige');
            }
            // Internationaler Frauentag
            if ($county == 'BE') {
                $this->saveHoliday($year, '0308', $county, 'Internationaler Frauentag');
            }
            // Fronleichnam
            if (in_array($county, ['BW', 'BY', 'HE', 'NW', 'RP', 'SL', 'SN', 'TH'])) {
                $this->saveHolidayByDate($year, strtotime('+60 day', $easter), $county, 'Fronleichnam');
            }
            // Maria Himmelfahrt
            if (in_array($county, ['SL', 'BY'])) {
                $this->saveHoliday($year, '0815', $county, 'Mariä Himmelfahrt');
            }
            // Reformationstag
            if (in_array($county, ['BB', 'MV', 'SN', 'ST', 'TH'])) {
                $this->saveHoliday($year, '1031', $county, 'Reformationstag');
            }
            // Allerheiligen
            if (in_array($county, ['BW', 'BY', 'NW', 'RP', 'SL'])) {
                $this->saveHoliday($year, '1101', $county, 'Allerheiligen');
            }
            // Buß- und Bettag (Letzter Mittwoch vor dem 23. November)
            if ($county == 'SN') {
                $nov23 = mktime(0, 0, 0, 11, 23, $year);
                $this->saveHolidayByDate($year, strtotime("last wednesday", $nov23), $county, 'Buß- und Bettag');
            }
        }
    }

    private function saveHoliday(int $year, string $md, string $county, string $name): void
    {
        $date = $year . '-' . substr($md, 0, 2) . '-' . substr($md, 2, 2);
        PublicHoliday::create([
            'date' => $date,
            'county' => $county,
            'name' => $name
        ]);
    }

    private function saveHolidayByDate(int $year, int $ts, string $county, string $name): void
    {
        PublicHoliday::create([
            'date' => date('Y-m-d', $ts),
            'county' => $county,
            'name' => $name
        ]);
    }
}
