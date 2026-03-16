<?php

namespace App\Services;

use App\Models\WorkTime;
use App\Models\NoWorkingDay;
use App\Models\PublicHoliday;
use App\Models\Pause;
use App\Core\Database;
use PDO;

class ExportService
{
    private int $userId;
    private string $startDate;
    private string $endDate;

    public function __construct(int $userId, string $startDate, string $endDate)
    {
        $this->userId = $userId;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
    }

    public function getExportData(): array
    {
        $daysArray = [];
        $weeksArray = [];

        // 1. Get all work times in range
        $db = Database::getConnection();
        $query = "SELECT wt.*, l.is_homeoffice 
                  FROM work_times wt 
                  LEFT JOIN locations l ON wt.location_id = l.id
                  WHERE wt.user_id = ? 
                  AND wt.start_time >= ? 
                  AND wt.start_time <= ?
                  ORDER BY wt.start_time ASC";
        $stmt = $db->prepare($query);
        $stmt->execute([$this->userId, $this->startDate . ' 00:00:00', $this->endDate . ' 23:59:59']);
        $workTimes = $stmt->fetchAll();

        $workTimesByDate = [];
        foreach ($workTimes as $wt) {
            $date = date('Y-m-d', strtotime($wt['start_time']));
            $workTimesByDate[$date][] = $wt;
        }

        // 2. Get all no-working days in range
        $noWorkingDays = NoWorkingDay::findByUser($this->userId);
        $noWorkingDaysByDate = [];
        foreach ($noWorkingDays as $nwd) {
            $current = strtotime($nwd['start_date']);
            $last = strtotime($nwd['end_date'] ?: $nwd['start_date']);
            while ($current <= $last) {
                $noWorkingDaysByDate[date('Y-m-d', $current)] = $nwd['type'];
                $current = strtotime('+1 day', $current);
            }
        }

        // 3. Get all public holidays in range
        $publicHolidays = PublicHoliday::findForUser($this->userId, null, $this->startDate, $this->endDate);
        $holidaysByDate = [];
        foreach ($publicHolidays as $ph) {
            $holidaysByDate[$ph['date']] = $ph['name'];
        }

        // 4. Iterate over every day in range
        $currentDate = strtotime($this->startDate);
        $endDateTs = strtotime($this->endDate);

        while ($currentDate <= $endDateTs) {
            $dateStr = date('Y-m-d', $currentDate);
            $year = (int)date('Y', $currentDate);
            $month = (int)date('m', $currentDate);
            $day = (int)date('d', $currentDate);
            $week = (int)date('W', $currentDate);
            $dayOfWeek = (int)date('w', $currentDate); // 0 (Sun) to 6 (Sat)

            $isWeekend = ($dayOfWeek == 0 || $dayOfWeek == 6);
            $isHoliday = isset($holidaysByDate[$dateStr]);
            $nwdType = $noWorkingDaysByDate[$dateStr] ?? null;

            $targetTime = 8.0;
            if ($isWeekend || $isHoliday || ($nwdType && $nwdType !== 'overtimeReduction')) {
                $targetTime = 0.0;
            }

            // Day data defaults
            $dayData = [
                'date' => date('d.m.Y', $currentDate),
                'vacation' => ($nwdType === 'vacation'),
                'illness' => ($nwdType === 'illness'),
                'overtimeReduction' => ($nwdType === 'overtimeReduction'),
                'homeoffice' => false,
                'start' => '',
                'end' => '',
                'pauseSum' => 0.0,
                'pauseComment' => '',
                'workSumNetto' => 0.0,
                'overtime' => 0.0,
                'timeAccount' => 0.0,
                'payoutAccount' => 0.0,
                'weekend' => $isWeekend,
                'holiday' => $isHoliday,
                'targetTime' => $targetTime
            ];

            if (isset($workTimesByDate[$dateStr])) {
                $totalNetto = 0;
                $starts = [];
                $ends = [];
                $pausesTotal = 0;
                $pauseComments = [];
                $isHo = false;

                foreach ($workTimesByDate[$dateStr] as $wt) {
                    if ($wt['is_homeoffice']) $isHo = true;
                    $starts[] = date('H:i', strtotime($wt['start_time']));
                    if ($wt['end_time']) {
                        $ends[] = date('H:i', strtotime($wt['end_time']));
                        $bruttoSeconds = strtotime($wt['end_time']) - strtotime($wt['start_time']);
                        
                        // Get pauses for this work time
                        $pauses = Pause::findByWorkTime($wt['id']);
                        $pauseSeconds = 0;
                        foreach ($pauses as $p) {
                            $pEnd = $p['end_time'] ?: $p['start_time'];
                            $pDuration = strtotime($pEnd) - strtotime($p['start_time']);
                            $pauseSeconds += $pDuration;
                            $pauseComments[] = date('H:i', strtotime($p['start_time'])) . '-' . date('H:i', strtotime($pEnd));
                        }
                        
                        $pausesTotal += $pauseSeconds;
                        $totalNetto += ($bruttoSeconds - $pauseSeconds);
                    }
                }

                $dayData['start'] = !empty($starts) ? min($starts) : '';
                $dayData['end'] = !empty($ends) ? max($ends) : '';
                $dayData['pauseSum'] = round($pausesTotal / 3600, 2);
                $dayData['pauseComment'] = implode(', ', $pauseComments);
                $dayData['workSumNetto'] = round($totalNetto / 3600, 2);
                $dayData['homeoffice'] = $isHo;
            }

            // Overtime Calculation (10% rule)
            $overtime = $dayData['workSumNetto'] - $targetTime;
            $dayData['overtime'] = $overtime;

            if ($targetTime > 0) {
                $toAccount = min($overtime, $targetTime * 0.1);
                $dayData['timeAccount'] = max(0, $toAccount);
                $dayData['payoutAccount'] = max(0, $overtime - $dayData['timeAccount']);
                
                // If negative overtime (undertime), it all goes to timeAccount
                if ($overtime < 0) {
                    $dayData['timeAccount'] = $overtime;
                    $dayData['payoutAccount'] = 0;
                }
            } else {
                $dayData['timeAccount'] = 0;
                $dayData['payoutAccount'] = max(0, $overtime);
            }

            $daysArray[$year][$month][$day] = $dayData;

            // Week aggregation
            if (!isset($weeksArray[$week])) {
                $weeksArray[$week] = [
                    'targetTimeSum' => 0,
                    'workSumNetto' => 0,
                    'overtimeSum' => 0,
                    'timeAccount' => 0,
                    'payoutAccount' => 0
                ];
            }
            $weeksArray[$week]['targetTimeSum'] += $targetTime;
            $weeksArray[$week]['workSumNetto'] += $dayData['workSumNetto'];
            $weeksArray[$week]['overtimeSum'] += $dayData['overtime'];
            $weeksArray[$week]['timeAccount'] += $dayData['timeAccount'];
            $weeksArray[$week]['payoutAccount'] += $dayData['payoutAccount'];

            $currentDate = strtotime('+1 day', $currentDate);
        }

        return [
            'days' => $daysArray,
            'weeks' => $weeksArray
        ];
    }
}
