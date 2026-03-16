<?php

namespace App\Controllers\Web;

use App\Controllers\Controller;
use App\Core\Template;
use App\Models\NoWorkingDay;
use App\Models\WorkTime;
use App\Services\ExportService;
use App\Services\TimesheetService;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class DashboardController extends Controller
{
    private Template $template;

    public function __construct()
    {
        $config = require __DIR__ . '/../../../config/config.php';
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['user_id'])) {
            header("Location: /weblogin");
            exit;
        }

        $this->template = new Template(__DIR__ . '/../../../views');
        $this->template->assign('allow_registration', ($config['allow_registration'] ?? false) === true);
    }

    public function index(): void
    {
        $userId = (int)$_SESSION['user_id'];
        
        // Filter aus Query-Parametern oder Session laden
        if (isset($_GET['year'])) {
            $year = (int)$_GET['year'];
            $_SESSION['filter_year'] = $year;
        } else {
            $year = $_SESSION['filter_year'] ?? (int)date('Y');
        }

        $workTimes = WorkTime::getFullHistoryByUser($userId, $year);
        $availableYears = NoWorkingDay::getYearsWithData($userId);

        $this->template->render('dashboard/index', [
            'title' => 'Meine Arbeitszeiten - Zeiterfassung',
            'workTimes' => $workTimes,
            'currentYear' => $year,
            'availableYears' => $availableYears
        ]);
    }

    public function export(): void
    {
        $userId = (int)$_SESSION['user_id'];
        $startDate = $_GET['start_date'] ?? date('Y-01-01');
        $endDate = $_GET['end_date'] ?? date('Y-m-d');

        $exportService = new ExportService($userId, $startDate, $endDate);
        $data = $exportService->getExportData();

        $timesheetService = new TimesheetService();
        $timesheetService->setDaysArray($data['days']);
        $timesheetService->setWeeksArray($data['weeks']);
        $spreadsheet = $timesheetService->generate();

        $filename = 'Arbeitszeiten_' . $startDate . '_bis_' . $endDate . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}
