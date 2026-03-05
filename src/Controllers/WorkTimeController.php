<?php

namespace App\Controllers;

use App\Models\WorkTime;
use App\Core\DateTimeHelper;

class WorkTimeController extends Controller
{
    public function index(): void
    {
        // Wenn keine user_id angegeben ist, nur die Zeiten des angemeldeten Benutzers anzeigen
        $userId = $_GET['user_id'] ?? null;
        $sinceHours = isset($_GET['since_hours']) ? (int)$_GET['since_hours'] : null;
        
        if ($userId === null && isset($this->userContext['sub'])) {
            $userId = $this->userContext['sub'];
        }

        if ($userId) {
            $worktimes = WorkTime::findByUser((int)$userId, $sinceHours);
        } else {
            $worktimes = WorkTime::all($sinceHours);
        }

        $this->jsonResponse($worktimes);
    }

    public function store(): void
    {
        $data = $this->getPostData();

        // Wenn keine user_id angegeben ist, die ID des angemeldeten Benutzers verwenden
        if (!isset($data['user_id']) && isset($this->userContext['sub'])) {
            $data['user_id'] = $this->userContext['sub'];
        }

        $requiredFields = ['user_id', 'location_id', 'start_time'];
        $missingFields = [];

        foreach ($requiredFields as $field) {
            if (!isset($data[$field])) {
                $missingFields[] = $field;
            }
        }
        
        if (!empty($missingFields)) {
            $this->jsonResponse([
                'error' => 'Missing required fields',
                'missing' => $missingFields
            ], 400);
            return;
        }

        // Datumswerte formatieren
        $data['start_time'] = DateTimeHelper::formatForDatabase($data['start_time']);
        if (!$data['start_time']) {
            $this->jsonResponse(['error' => 'Invalid start_time format'], 400);
            return;
        }

        if (isset($data['end_time'])) {
            $data['end_time'] = DateTimeHelper::formatForDatabase($data['end_time']);
            if (!$data['end_time']) {
                $this->jsonResponse(['error' => 'Invalid end_time format'], 400);
                return;
            }
        }

        $id = WorkTime::create($data);
        if ($id) {
            $this->jsonResponse([
                'id' => $id,
                'message' => 'Work time created successfully'
            ], 201);
        } else {
            $this->jsonResponse(['error' => 'Failed to create work time'], 500);
        }
    }

    public function update(array $params): void
    {
        $id = (int)$params['id'];
        $data = $this->getPostData();

        if (empty($data)) {
            $this->jsonResponse(['error' => 'No data provided'], 400);
            return;
        }

        // Datumswerte formatieren, falls vorhanden
        if (isset($data['start_time'])) {
            $data['start_time'] = DateTimeHelper::formatForDatabase($data['start_time']);
            if (!$data['start_time']) {
                $this->jsonResponse(['error' => 'Invalid start_time format'], 400);
                return;
            }
        }
        if (isset($data['end_time'])) {
            $data['end_time'] = DateTimeHelper::formatForDatabase($data['end_time']);
            if (!$data['end_time']) {
                $this->jsonResponse(['error' => 'Invalid end_time format'], 400);
                return;
            }
        }

        if (WorkTime::update($id, $data)) {
            $this->jsonResponse(['message' => 'Work time updated successfully']);
        } else {
            $this->jsonResponse(['error' => 'Failed to update work time'], 500);
        }
    }

    public function replace(array $params): void
    {
        $id = (int)$params['id'];
        $data = $this->getPostData();

        // Überprüfen, ob der Eintrag existiert
        $worktime = WorkTime::find($id);
        if (!$worktime) {
            $this->jsonResponse(['error' => 'Work time not found'], 404);
            return;
        }

        // Wenn keine user_id angegeben ist, die ID des angemeldeten Benutzers verwenden
        if (!isset($data['user_id']) && isset($this->userContext['sub'])) {
            $data['user_id'] = $this->userContext['sub'];
        }

        // Bei PUT müssen alle Pflichtfelder vorhanden sein
        $requiredFields = ['user_id', 'location_id', 'start_time'];
        $missingFields = [];

        foreach ($requiredFields as $field) {
            if (!isset($data[$field])) {
                $missingFields[] = $field;
            }
        }

        if (!empty($missingFields)) {
            $this->jsonResponse([
                'error' => 'Missing required fields for PUT',
                'missing' => $missingFields
            ], 400);
            return;
        }

        // Datumswerte formatieren
        $data['start_time'] = DateTimeHelper::formatForDatabase($data['start_time']);
        if (!$data['start_time']) {
            $this->jsonResponse(['error' => 'Invalid start_time format'], 400);
            return;
        }

        if (isset($data['end_time'])) {
            $data['end_time'] = DateTimeHelper::formatForDatabase($data['end_time']);
            if (!$data['end_time']) {
                $this->jsonResponse(['error' => 'Invalid end_time format'], 400);
                return;
            }
        } else {
            // Bei PUT setzen wir end_time auf null, wenn es nicht mitgegeben wird
            $data['end_time'] = null;
        }

        if (WorkTime::update($id, $data)) {
            $this->jsonResponse(['message' => 'Work time replaced successfully']);
        } else {
            $this->jsonResponse(['error' => 'Failed to replace work time'], 500);
        }
    }

    public function destroy(array $params): void
    {
        $id = (int)$params['id'];

        if (WorkTime::delete($id)) {
            $this->jsonResponse(['message' => 'Work time deleted successfully']);
        } else {
            $this->jsonResponse(['error' => 'Failed to delete work time'], 500);
        }
    }
}
