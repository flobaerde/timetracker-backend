<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Exception;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class TimesheetService
{
    private Spreadsheet $spreadsheet;
    private array $daysArray = [];
    private array $weeksArray = [];

    private array $styleArrayBasic = [
        'font' => [
            'name' => 'Arial',
            'size' => 10
        ]
    ];

    private array $styleArray = [
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN,
                'color' => ['argb' => '00000000']
            ],
        ]
    ];

    private array $styleArraySums = [
        'font' => ['bold' => true],
    ];

    public function __construct()
    {
        $this->spreadsheet = new Spreadsheet();
        try {
            $this->spreadsheet->getDefaultStyle()->getFont()->applyFromArray($this->styleArrayBasic);
        } catch (Exception $e) {
            // Silence
        }
        try {
            $this->spreadsheet->removeSheetByIndex(0);
        } catch (Exception $e) {
            // Silence
        }
    }

    public function setDaysArray(array $array): void
    {
        $this->daysArray = $array;
    }

    public function setWeeksArray(array $array): void
    {
        $this->weeksArray = $array;
    }

    public function generate(): Spreadsheet
    {
        $this->addWeekOverview();
        $this->addFullMonthSheets();
        $this->addWorkdaysSheet();
        
        return $this->spreadsheet;
    }

    private function addWeekOverview(): void
    {
        $row = 1;
        $this->spreadsheet->createSheet()->setTitle("Wochenübersicht");
        try {
            $this->spreadsheet->setActiveSheetIndexByName("Wochenübersicht");
        } catch (Exception $e) {
            // Silence
        }
        $activeSheet = $this->spreadsheet->getActiveSheet();
        $activeSheet->getPageSetup()
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setOrientation(PageSetup::ORIENTATION_PORTRAIT);

        $activeSheet->getStyle('A')->getAlignment()->setHorizontal('left');
        $activeSheet->getStyle('B')->getAlignment()->setHorizontal('right');
        $activeSheet->getStyle('C')->getAlignment()->setHorizontal('right');
        $activeSheet->getStyle('D')->getAlignment()->setHorizontal('right');

        $activeSheet->getColumnDimension('A')->setWidth(12);
        $activeSheet->getColumnDimension('B')->setWidth(8);
        $activeSheet->getColumnDimension('C')->setWidth(8);
        $activeSheet->getColumnDimension('D')->setWidth(8);

        try {
            $activeSheet->mergeCells("A" . $row . ":D" . $row);
        } catch (Exception $e) {
            // Silence
        }
        $activeSheet->getStyle("A" . $row)->getFont()->setSize(16);
        $activeSheet->setCellValue('A' . $row, "Wochenübersicht");
        $row += 2;
        $firstRow = $row;

        $activeSheet->setCellValue('A' . $row, "KW");
        $activeSheet->setCellValue('B' . $row, "Soll-Zeit");
        $activeSheet->setCellValue('C' . $row, "Ist-Zeit");
        $activeSheet->setCellValue('D' . $row, "Differenz");
        $activeSheet->setCellValue('E' . $row, "Zeitkonto");
        $activeSheet->setCellValue('F' . $row, "Aus-zahlung");
        $activeSheet->getStyle((string)$row)->getAlignment()->setHorizontal('center');
        $activeSheet->getStyle((string)$row)->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
        $activeSheet->getStyle((string)$row)->getAlignment()->setWrapText(true);
        $activeSheet->getStyle('C')->getNumberFormat()->setFormatCode('0.00');
        $activeSheet->getStyle('D')->getNumberFormat()->setFormatCode('0.00');
        $activeSheet->getStyle('E')->getNumberFormat()->setFormatCode('0.00');
        $activeSheet->getStyle('F')->getNumberFormat()->setFormatCode('0.00');

        foreach ($this->weeksArray as $week => $wArray) {
            $row += 1;
            $activeSheet->setCellValue('A' . $row, $week);
            $activeSheet->setCellValue('B' . $row, $wArray['targetTimeSum']);
            $activeSheet->setCellValue('C' . $row, $wArray['workSumNetto']);
            $activeSheet->setCellValue('D' . $row, $wArray['overtimeSum']);
            $activeSheet->setCellValue('E' . $row, $wArray['timeAccount']);
            $activeSheet->setCellValue('F' . $row, $wArray['payoutAccount']);
        }
        try {
            $activeSheet->getStyle('A' . $firstRow . ':F' . $row)->applyFromArray($this->styleArray);
        } catch (Exception $e) {
            // Silence
        }

        $row = $row + 2;
        $activeSheet->setCellValue('A' . $row, 'Summen');
        $activeSheet->setCellValue('B' . $row, '=SUM(B' . $firstRow . ':B' . ($row - 2) . ')');
        $activeSheet->setCellValue('C' . $row, '=SUM(C' . $firstRow . ':C' . ($row - 2) . ')');
        $activeSheet->setCellValue('D' . $row, '=SUM(D' . $firstRow . ':D' . ($row - 2) . ')');
        $activeSheet->setCellValue('E' . $row, '=SUM(E' . $firstRow . ':E' . ($row - 2) . ')');
        $activeSheet->setCellValue('F' . $row, '=SUM(F' . $firstRow . ':F' . ($row - 2) . ')');
        try {
            $activeSheet->getStyle('A' . $row . ':F' . $row)->applyFromArray($this->styleArraySums);
        } catch (Exception $e) {
            // Silence
        }
    }

    private function addFullMonthSheets(): void
    {
        foreach ($this->daysArray as $year => $yArray) {
            foreach ($yArray as $month => $mArray) {
                $row = 1;
                $this->spreadsheet->createSheet()->setTitle($this->zf($month) . " " . $year);
                try {
                    $this->spreadsheet->setActiveSheetIndexByName($this->zf($month) . " " . $year);
                } catch (Exception $e) {
                    // Silence
                }
                $activeSheet = $this->spreadsheet->getActiveSheet();
                $activeSheet->getPageSetup()
                    ->setPaperSize(PageSetup::PAPERSIZE_A4)
                    ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);

                $activeSheet->getStyle('A')->getAlignment()->setHorizontal('left');
                $activeSheet->getStyle('B')->getAlignment()->setHorizontal('center');
                $activeSheet->getStyle('C')->getAlignment()->setHorizontal('center');
                $activeSheet->getStyle('D')->getAlignment()->setHorizontal('center');
                $activeSheet->getStyle('E')->getAlignment()->setHorizontal('center');
                $activeSheet->getStyle('F')->getAlignment()->setHorizontal('right');
                $activeSheet->getStyle('G')->getAlignment()->setHorizontal('right');
                $activeSheet->getStyle('H')->getAlignment()->setHorizontal('right');
                $activeSheet->getStyle('I')->getAlignment()->setHorizontal('right');
                $activeSheet->getStyle('J')->getAlignment()->setHorizontal('right');
                $activeSheet->getStyle('K')->getAlignment()->setHorizontal('right');
                $activeSheet->getStyle('L')->getAlignment()->setHorizontal('right');
                $activeSheet->getStyle('M')->getAlignment()->setHorizontal('right');

                $activeSheet->getColumnDimension('A')->setWidth(11);
                $activeSheet->getColumnDimension('B')->setWidth(4);
                $activeSheet->getColumnDimension('C')->setWidth(4);
                $activeSheet->getColumnDimension('D')->setWidth(4);
                $activeSheet->getColumnDimension('E')->setWidth(4);
                $activeSheet->getColumnDimension('F')->setWidth(8);
                $activeSheet->getColumnDimension('G')->setWidth(8);
                $activeSheet->getColumnDimension('H')->setWidth(8);
                $activeSheet->getColumnDimension('I')->setWidth(18);
                $activeSheet->getColumnDimension('J')->setWidth(8);
                $activeSheet->getColumnDimension('K')->setWidth(8);
                $activeSheet->getColumnDimension('L')->setWidth(8);
                $activeSheet->getColumnDimension('M')->setWidth(8);

                $activeSheet->getStyle('J')->getNumberFormat()->setFormatCode('0.00');
                $activeSheet->getStyle('K')->getNumberFormat()->setFormatCode('0.00');
                $activeSheet->getStyle('L')->getNumberFormat()->setFormatCode('0.00');
                $activeSheet->getStyle('M')->getNumberFormat()->setFormatCode('0.00');

                try {
                    $activeSheet->mergeCells("A" . $row . ":G" . $row);
                } catch (Exception $e) {
                    // Silence
                }
                $activeSheet->getStyle("A" . $row)->getFont()->setSize(16);
                $activeSheet->setCellValue('A' . $row, $this->getMonthName((int)$month) . " " . $year);
                $row += 2;
                $firstRow = $row;

                $activeSheet->setCellValue('A' . $row, "Datum");
                $activeSheet->setCellValue('B' . $row, "U");
                $activeSheet->setCellValue('C' . $row, "Ü");
                $activeSheet->setCellValue('D' . $row, "K");
                $activeSheet->setCellValue('E' . $row, "HO");
                $activeSheet->setCellValue('F' . $row, "Arbeits-beginn");
                $activeSheet->setCellValue('G' . $row, "Arbeits-ende");
                $activeSheet->setCellValue('H' . $row, "Pause in Std.");
                $activeSheet->setCellValue('I' . $row, "Pausenzeitraum");
                $activeSheet->setCellValue('J' . $row, "Dauer in Std.");
                $activeSheet->setCellValue('K' . $row, "Differenz in Std.");
                $activeSheet->setCellValue('L' . $row, "Zeit-konto");
                $activeSheet->setCellValue('M' . $row, "Aus-zahlung");
                $activeSheet->getStyle((string)$row)->getAlignment()->setHorizontal('center');
                $activeSheet->getStyle((string)$row)->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
                $activeSheet->getStyle((string)$row)->getAlignment()->setWrapText(true);

                $lastDayOfMonth = (int)date("t", strtotime($year . "-" . $month . "-01"));
                for ($d = 1; $d <= $lastDayOfMonth; $d++) {
                    $row += 1;
                    $activeSheet->setCellValue('A' . $row, $this->zf($d) . "." . $month . "." . $year);
                    if (isset($mArray[$d])) {
                        $activeSheet->setCellValue('B' . $row, $mArray[$d]['vacation'] ? "X" : "");
                        $activeSheet->setCellValue('C' . $row, $mArray[$d]['overtimeReduction'] ? "X" : "");
                        $activeSheet->setCellValue('D' . $row, $mArray[$d]['illness'] ? "X" : "");
                        $activeSheet->setCellValue('E' . $row, $mArray[$d]['homeoffice'] ? "X" : "");
                        $activeSheet->setCellValue('F' . $row, $mArray[$d]['start']);
                        $activeSheet->setCellValue('G' . $row, $mArray[$d]['end']);
                        $activeSheet->setCellValue('H' . $row, ($mArray[$d]['pauseSum'] > 0) ? $mArray[$d]['pauseSum'] : "");
                        $activeSheet->setCellValue('I' . $row, $mArray[$d]['pauseComment']);
                        $activeSheet->setCellValue('J' . $row, $mArray[$d]['workSumNetto']);
                        $activeSheet->setCellValue('K' . $row, $mArray[$d]['overtime']);
                        $activeSheet->setCellValue('L' . $row, $mArray[$d]['timeAccount'] != 0 ? $mArray[$d]['timeAccount'] : "");
                        $activeSheet->setCellValue('M' . $row, $mArray[$d]['payoutAccount'] != 0 ? $mArray[$d]['payoutAccount'] : "");

                        if ($mArray[$d]['weekend'] || $mArray[$d]['holiday']) {
                            $activeSheet->getStyle('A' . $row . ":" . 'M' . $row)->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()->setARGB('00CCCCCC');
                        } elseif ($mArray[$d]['vacation'] || $mArray[$d]['illness'] || $mArray[$d]['overtimeReduction']) {
                            $activeSheet->getStyle('A' . $row . ":" . 'M' . $row)->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()->setARGB('00EEEEEE');
                        }
                    }
                }

                try {
                    $activeSheet->getStyle('A' . $firstRow . ':M' . $row)->applyFromArray($this->styleArray);
                } catch (Exception $e) {
                    // Silence
                }

                $row = $row + 2;
                $activeSheet->setCellValue('A' . $row, 'Summen');
                $activeSheet->setCellValue('J' . $row, '=SUM(J' . $firstRow . ':J' . ($row - 2) . ')');
                $activeSheet->setCellValue('K' . $row, '=SUM(K' . $firstRow . ':K' . ($row - 2) . ')');
                $activeSheet->setCellValue('L' . $row, '=SUM(L' . $firstRow . ':L' . ($row - 2) . ')');
                $activeSheet->setCellValue('M' . $row, '=SUM(M' . $firstRow . ':M' . ($row - 2) . ')');
                try {
                    $activeSheet->getStyle('A' . $row . ':M' . $row)->applyFromArray($this->styleArraySums);
                } catch (Exception $e) {
                    // Silence
                }
            }
        }
    }

    private function addWorkdaysSheet(): void
    {
        $row = 1;
        $this->spreadsheet->createSheet()->setTitle("Übersicht");
        try {
            $this->spreadsheet->setActiveSheetIndexByName("Übersicht");
        } catch (Exception $e) {
            // Silence
        }
        $activeSheet = $this->spreadsheet->getActiveSheet();
        $activeSheet->getPageSetup()
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setOrientation(PageSetup::ORIENTATION_PORTRAIT);

        $activeSheet->getStyle('A')->getAlignment()->setHorizontal('left');
        $activeSheet->getStyle('B')->getAlignment()->setHorizontal('center');
        $activeSheet->getStyle('C')->getAlignment()->setHorizontal('center');
        $activeSheet->getStyle('D')->getAlignment()->setHorizontal('center');
        $activeSheet->getStyle('E')->getAlignment()->setHorizontal('center');
        $activeSheet->getStyle('F')->getAlignment()->setHorizontal('right');
        $activeSheet->getStyle('G')->getAlignment()->setHorizontal('right');
        $activeSheet->getStyle('H')->getAlignment()->setHorizontal('right');
        $activeSheet->getStyle('I')->getAlignment()->setHorizontal('right');
        $activeSheet->getStyle('J')->getAlignment()->setHorizontal('right');
        $activeSheet->getStyle('K')->getAlignment()->setHorizontal('right');
        $activeSheet->getStyle('L')->getAlignment()->setHorizontal('right');
        $activeSheet->getStyle('M')->getAlignment()->setHorizontal('right');

        $activeSheet->getColumnDimension('A')->setWidth(11);
        $activeSheet->getColumnDimension('B')->setWidth(4);
        $activeSheet->getColumnDimension('C')->setWidth(4);
        $activeSheet->getColumnDimension('D')->setWidth(4);
        $activeSheet->getColumnDimension('E')->setWidth(4);
        $activeSheet->getColumnDimension('F')->setWidth(8);
        $activeSheet->getColumnDimension('G')->setWidth(8);
        $activeSheet->getColumnDimension('H')->setWidth(8);
        $activeSheet->getColumnDimension('I')->setWidth(18);
        $activeSheet->getColumnDimension('J')->setWidth(8);
        $activeSheet->getColumnDimension('K')->setWidth(8);
        $activeSheet->getColumnDimension('L')->setWidth(8);
        $activeSheet->getColumnDimension('M')->setWidth(8);

        $activeSheet->getStyle('J')->getNumberFormat()->setFormatCode('0.00');
        $activeSheet->getStyle('K')->getNumberFormat()->setFormatCode('0.00');
        $activeSheet->getStyle('L')->getNumberFormat()->setFormatCode('0.00');
        $activeSheet->getStyle('M')->getNumberFormat()->setFormatCode('0.00');

        $activeSheet->getStyle("A" . $row)->getFont()->setSize(16);
        $activeSheet->setCellValue('A' . $row, "Arbeitszeiten");
        $row += 2;
        $firstRow = $row;

        $activeSheet->setCellValue('A' . $row, "Datum");
        $activeSheet->setCellValue('B' . $row, "U");
        $activeSheet->setCellValue('C' . $row, "Ü");
        $activeSheet->setCellValue('D' . $row, "K");
        $activeSheet->setCellValue('E' . $row, "HO");
        $activeSheet->setCellValue('F' . $row, "Arbeits-beginn");
        $activeSheet->setCellValue('G' . $row, "Arbeits-ende");
        $activeSheet->setCellValue('H' . $row, "Pause in Std.");
        $activeSheet->setCellValue('I' . $row, "Pausenzeitraum");
        $activeSheet->setCellValue('J' . $row, "Dauer in Std.");
        $activeSheet->setCellValue('K' . $row, "Differenz in Std.");
        $activeSheet->setCellValue('L' . $row, "Zeit-konto");
        $activeSheet->setCellValue('M' . $row, "Aus-zahlung");
        $activeSheet->getStyle((string)$row)->getAlignment()->setHorizontal('center');
        $activeSheet->getStyle((string)$row)->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
        $activeSheet->getStyle((string)$row)->getAlignment()->setWrapText(true);

        foreach ($this->daysArray as $year => $yArray) {
            foreach ($yArray as $month => $mArray) {
                foreach ($mArray as $day => $dArray) {
                    if ($dArray['workSumNetto'] > 0 || $dArray['overtimeReduction']) {
                        $row += 1;
                        $activeSheet->setCellValue('A' . $row, $dArray['date']);
                        $activeSheet->setCellValue('B' . $row, $dArray['vacation'] ? "X" : "");
                        $activeSheet->setCellValue('C' . $row, $dArray['overtimeReduction'] ? "X" : "");
                        $activeSheet->setCellValue('D' . $row, $dArray['illness'] ? "X" : "");
                        $activeSheet->setCellValue('E' . $row, $dArray['homeoffice'] ? "X" : "");
                        $activeSheet->setCellValue('F' . $row, $dArray['start']);
                        $activeSheet->setCellValue('G' . $row, $dArray['end']);
                        $activeSheet->setCellValue('H' . $row, ($dArray['pauseSum'] > 0) ? $dArray['pauseSum'] : "");
                        $activeSheet->setCellValue('I' . $row, $dArray['pauseComment']);
                        $activeSheet->setCellValue('J' . $row, $dArray['workSumNetto']);
                        $activeSheet->setCellValue('K' . $row, $dArray['overtime']);
                        $activeSheet->setCellValue('L' . $row, $dArray['timeAccount'] != 0 ? $dArray['timeAccount'] : "");
                        $activeSheet->setCellValue('M' . $row, $dArray['payoutAccount'] != 0 ? $dArray['payoutAccount'] : "");

                        if ($dArray['weekend'] || $dArray['holiday']) {
                            $activeSheet->getStyle('A' . $row . ":" . 'M' . $row)->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()->setARGB('00CCCCCC');
                        } elseif ($dArray['vacation'] || $dArray['illness'] || $dArray['overtimeReduction']) {
                            $activeSheet->getStyle('A' . $row . ":" . 'M' . $row)->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()->setARGB('00EEEEEE');
                        }
                    }
                }
            }
        }

        try {
            $activeSheet->getStyle('A' . $firstRow . ':M' . $row)->applyFromArray($this->styleArray);
        } catch (Exception $e) {
            // Silence
        }

        $row = $row + 2;
        $activeSheet->setCellValue('A' . $row, 'Summen');
        $activeSheet->setCellValue('J' . $row, '=SUM(J' . $firstRow . ':J' . ($row - 2) . ')');
        $activeSheet->setCellValue('K' . $row, '=SUM(K' . $firstRow . ':K' . ($row - 2) . ')');
        $activeSheet->setCellValue('L' . $row, '=SUM(L' . $firstRow . ':L' . ($row - 2) . ')');
        $activeSheet->setCellValue('M' . $row, '=SUM(M' . $firstRow . ':M' . ($row - 2) . ')');
        try {
            $activeSheet->getStyle('A' . $row . ':M' . $row)->applyFromArray($this->styleArraySums);
        } catch (Exception $e) {
            // Silence
        }
    }

    private function zf($int): string
    {
        return str_pad((string)$int, 2, '0', STR_PAD_LEFT);
    }

    private function getMonthName(int $month): string
    {
        $array = ["Januar", "Februar", "März", "April", "Mai", "Juni", "Juli", "August", "September", "Oktober", "November", "Dezember"];
        return $array[$month - 1] ?? "ERROR";
    }
}
