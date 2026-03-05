<?php

namespace App\Controllers;

use App\Models\Pause;
use App\Models\WorkTime;
use App\Core\DateTimeHelper;

class PauseController extends Controller
{
    public function index(): void
    {
        $workTimeId = $_GET['worktime_id'] ?? null;

        if ($workTimeId) {
            $pauses = Pause::findByWorkTime((int)$workTimeId);
        } else {
            $pauses = Pause::all();
        }

        $this->jsonResponse($pauses);
    }

    public function store(): void
    {
        $data = $this->getPostData();

        $requiredFields = ['worktime_id', 'start_time'];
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

        // Map worktime_id to work_time_id for database
        $data['work_time_id'] = $data['worktime_id'];
        unset($data['worktime_id']);

        $validationError = $this->validatePauseData($data);
        if ($validationError) {
            $this->jsonResponse(['error' => $validationError], 400);
            return;
        }

        $id = Pause::create($data);
        if ($id) {
            $this->jsonResponse([
                'id' => $id,
                'message' => 'Pause created successfully'
            ], 201);
        } else {
            $this->jsonResponse(['error' => 'Failed to create pause'], 500);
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

        if (isset($data['worktime_id'])) {
            $this->jsonResponse(['error' => 'Updating worktime_id is not allowed'], 400);
            return;
        }

        $pause = Pause::find($id);
        if (!$pause) {
            $this->jsonResponse(['error' => 'Pause not found'], 404);
            return;
        }

        // Merge with existing data for validation
        $mergedData = array_merge($pause, $data);
        $validationError = $this->validatePauseData($mergedData);
        if ($validationError) {
            $this->jsonResponse(['error' => $validationError], 400);
            return;
        }

        // Prepare data for update (only fields that are in $data and valid for database)
        $updateData = [];
        if (isset($data['start_time'])) {
            $updateData['start_time'] = DateTimeHelper::formatForDatabase($data['start_time']);
        }
        if (isset($data['end_time'])) {
            $updateData['end_time'] = DateTimeHelper::formatForDatabase($data['end_time']);
        }

        if (Pause::update($id, $updateData)) {
            $this->jsonResponse(['message' => 'Pause updated successfully']);
        } else {
            $this->jsonResponse(['error' => 'Failed to update pause'], 500);
        }
    }

    public function replace(array $params): void
    {
        $id = (int)$params['id'];
        $data = $this->getPostData();

        $pause = Pause::find($id);
        if (!$pause) {
            $this->jsonResponse(['error' => 'Pause not found'], 404);
            return;
        }

        if (isset($data['worktime_id'])) {
            $this->jsonResponse(['error' => 'Replacing worktime_id is not allowed'], 400);
            return;
        }

        $requiredFields = ['start_time'];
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

        // Data for validation must include work_time_id from existing pause
        $validationData = $data;
        $validationData['work_time_id'] = $pause['work_time_id'];

        $validationError = $this->validatePauseData($validationData);
        if ($validationError) {
            $this->jsonResponse(['error' => $validationError], 400);
            return;
        }

        $replaceData = [
            'start_time' => DateTimeHelper::formatForDatabase($data['start_time']),
            'end_time' => isset($data['end_time']) ? DateTimeHelper::formatForDatabase($data['end_time']) : null
        ];

        if (Pause::update($id, $replaceData)) {
            $this->jsonResponse(['message' => 'Pause replaced successfully']);
        } else {
            $this->jsonResponse(['error' => 'Failed to replace pause'], 500);
        }
    }

    public function destroy(array $params): void
    {
        $id = (int)$params['id'];

        if (Pause::delete($id)) {
            $this->jsonResponse(['message' => 'Pause deleted successfully']);
        } else {
            $this->jsonResponse(['error' => 'Failed to delete pause'], 500);
        }
    }

    private function validatePauseData(array &$data): ?string
    {
        // Format dates and validate format
        $data['start_time'] = DateTimeHelper::formatForDatabase($data['start_time']);
        if (!$data['start_time']) {
            return 'Invalid start_time format';
        }

        if (isset($data['end_time']) && $data['end_time'] !== null) {
            $data['end_time'] = DateTimeHelper::formatForDatabase($data['end_time']);
            if (!$data['end_time']) {
                return 'Invalid end_time format';
            }
        }

        // Check start_time < end_time
        if (isset($data['end_time']) && $data['end_time'] !== null) {
            if (strtotime($data['start_time']) >= strtotime($data['end_time'])) {
                return 'Start time must be before end time';
            }
        }

        // Check work_time context
        $workTime = WorkTime::find($data['work_time_id']);
        if (!$workTime) {
            return 'Work time not found';
        }

        $pauseStart = strtotime($data['start_time']);
        $wtStart = strtotime($workTime['start_time']);

        if ($pauseStart < $wtStart) {
            return 'Pause start time must be after work time start time';
        }

        if (isset($data['end_time']) && $data['end_time'] !== null) {
            $pauseEnd = strtotime($data['end_time']);
            if ($workTime['end_time'] !== null) {
                $wtEnd = strtotime($workTime['end_time']);
                if ($pauseEnd > $wtEnd) {
                    return 'Pause end time must be before work time end time';
                }
            }
        }

        return null;
    }
}
