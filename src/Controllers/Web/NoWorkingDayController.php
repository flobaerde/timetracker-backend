<?php

namespace App\Controllers\Web;

use App\Controllers\Controller;
use App\Core\Template;
use App\Models\NoWorkingDay;
use App\Models\PublicHoliday;

class NoWorkingDayController extends Controller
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

        if (isset($_GET['filter_submitted'])) {
            $showHolidays = isset($_GET['show_holidays']) && $_GET['show_holidays'] === '1';
            $_SESSION['noworkingdays_show_holidays'] = $showHolidays;
        } else {
            $showHolidays = $_SESSION['noworkingdays_show_holidays'] ?? true;
        }

        $days = NoWorkingDay::findByUser($userId, $year);
        $publicHolidays = $showHolidays ? PublicHoliday::findForUser($userId, $year) : [];
        $availableYears = NoWorkingDay::getYearsWithData($userId);

        $this->template->render('noworkingdays/index', [
            'title' => 'Meine arbeitsfreien Tage - Zeiterfassung',
            'days' => $days,
            'publicHolidays' => $publicHolidays,
            'currentYear' => $year,
            'showHolidays' => $showHolidays,
            'availableYears' => $availableYears
        ]);
    }

    public function store(): void
    {
        $userId = (int)$_SESSION['user_id'];
        $startDate = $_POST['start_date'] ?? null;
        $endDate = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
        $type = $_POST['type'] ?? 'vacation';

        // Wenn Start- und Enddatum identisch sind, soll dies nur als einzelner Tag gespeichert werden (Enddatum bleibt leer).
        if ($endDate === $startDate) {
            $endDate = null;
        }

        $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest';

        if (!$startDate) {
            $this->respondWithError('Startdatum ist erforderlich.', $isAjax);
            return;
        }

        if ($endDate && $endDate < $startDate) {
            $this->respondWithError('Das Enddatum muss nach dem Startdatum liegen.', $isAjax);
            return;
        }

        if (NoWorkingDay::hasOverlap($userId, $startDate, $endDate)) {
            $this->respondWithError('Der Zeitraum überschneidet sich mit einem bestehenden Zeitraum.', $isAjax);
            return;
        }

        $data = [
            'user_id' => $userId,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'type' => $type
        ];

        NoWorkingDay::create($data);

        if ($isAjax) {
            http_response_code(200);
            echo json_encode(['success' => true]);
            exit;
        }

        header("Location: /noworkingdays");
    }

    private function respondWithError(string $message, bool $isAjax): void
    {
        if ($isAjax) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $message]);
            exit;
        }
        
        // Non-AJAX fallback (though currently mostly used via AJAX in modal)
        $_SESSION['error'] = $message;
        header("Location: /noworkingdays");
        exit;
    }

    public function update(array $params): void
    {
        $id = (int)$params['id'];
        $userId = (int)$_SESSION['user_id'];
        
        $day = NoWorkingDay::find($id);
        if (!$day || (int)$day['user_id'] !== $userId) {
            header("Location: /noworkingdays");
            return;
        }

        $startDate = $_POST['start_date'] ?? $day['start_date'];
        $endDate = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
        $type = $_POST['type'] ?? $day['type'];

        // Wenn Start- und Enddatum identisch sind, soll dies nur als einzelner Tag gespeichert werden (Enddatum bleibt leer).
        if ($endDate === $startDate) {
            $endDate = null;
        }

        $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest';

        if ($endDate && $endDate < $startDate) {
            $this->respondWithError('Das Enddatum muss nach dem Startdatum liegen.', $isAjax);
            return;
        }

        if (NoWorkingDay::hasOverlap($userId, $startDate, $endDate, $id)) {
            $this->respondWithError('Der Zeitraum überschneidet sich mit einem bestehenden Zeitraum.', $isAjax);
            return;
        }

        $data = [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'type' => $type
        ];

        NoWorkingDay::update($id, $data);

        if ($isAjax) {
            http_response_code(200);
            echo json_encode(['success' => true]);
            exit;
        }

        header("Location: /noworkingdays");
    }

    public function delete(array $params): void
    {
        $id = (int)$params['id'];
        $userId = (int)$_SESSION['user_id'];

        $day = NoWorkingDay::find($id);
        if ($day && (int)$day['user_id'] === $userId) {
            NoWorkingDay::delete($id);
        }

        header("Location: /noworkingdays");
    }
}
