<?php

namespace App\Controllers\Api;

use App\Controllers\ApiController;
use App\Repositories\PauseRepository;
use App\Repositories\WorkTimeRepository;

class PauseController extends ApiController
{
    private PauseRepository $pauseRepository;
    private WorkTimeRepository $workTimeRepository;

    public function __construct()
    {
        $this->pauseRepository = new PauseRepository();
        $this->workTimeRepository = new WorkTimeRepository();
    }

    public function index(): void
    {
        $workTimeId = $_GET['work_time_id'] ?? $_GET['worktime_id'] ?? null;
        if (!$workTimeId) {
            $this->errorResponse('work_time_id is required', 400);
            return;
        }

        $pauses = $this->pauseRepository->findByWorkTime((int)$workTimeId);
        $this->successResponse(array_map(fn($p) => $p->toArray(), $pauses));
    }

    public function store(): void
    {
        $data = $this->getPostData();
        
        // Kompatibilität für worktime_id
        if (!isset($data['work_time_id']) && isset($data['worktime_id'])) {
            $data['work_time_id'] = $data['worktime_id'];
        }

        $validation = $this->validateRequest($data, ['work_time_id', 'start_time'], ['start_time', 'end_time']);

        if (isset($validation['errors'])) {
            $this->errorResponse('Validation failed', 400, $validation['errors']);
            return;
        }

        $validationError = $this->validatePauseLogic($validation['data']);
        if ($validationError) {
            $this->errorResponse($validationError, 400);
            return;
        }

        $id = $this->pauseRepository->create($validation['data']);
        if ($id) {
            $this->successResponse(['id' => $id, 'message' => 'Pause created successfully'], 201);
        } else {
            $this->errorResponse('Failed to create pause', 500);
        }
    }

    public function update(array $params): void
    {
        $id = (int)$params['id'];
        $data = $this->getPostData();

        $pause = $this->pauseRepository->findById($id);
        if (!$pause) {
            $this->errorResponse('Pause not found', 404);
            return;
        }

        $validation = $this->validateRequest($data, [], ['start_time', 'end_time']);
        if (isset($validation['errors'])) {
            $this->errorResponse('Validation failed', 400, $validation['errors']);
            return;
        }

        $mergedData = array_merge($pause->toArray(), $validation['data']);
        $validationError = $this->validatePauseLogic($mergedData);
        if ($validationError) {
            $this->errorResponse($validationError, 400);
            return;
        }

        if ($this->pauseRepository->update($id, $validation['data'])) {
            $this->successResponse(['message' => 'Pause updated successfully']);
        } else {
            $this->errorResponse('Failed to update pause', 500);
        }
    }

    public function replace(array $params): void
    {
        $id = (int)$params['id'];
        $data = $this->getPostData();

        $pause = $this->pauseRepository->findById($id);
        if (!$pause) {
            $this->errorResponse('Pause not found', 404);
            return;
        }

        $validation = $this->validateRequest($data, ['start_time'], ['start_time', 'end_time']);
        if (isset($validation['errors'])) {
            $this->errorResponse('Validation failed', 400, $validation['errors']);
            return;
        }

        $replaceData = $validation['data'];
        $replaceData['work_time_id'] = $pause->workTimeId;
        if (!isset($replaceData['end_time'])) {
            $replaceData['end_time'] = null;
        }

        $validationError = $this->validatePauseLogic($replaceData);
        if ($validationError) {
            $this->errorResponse($validationError, 400);
            return;
        }

        if ($this->pauseRepository->update($id, $replaceData)) {
            $this->successResponse(['message' => 'Pause replaced successfully']);
        } else {
            $this->errorResponse('Failed to replace pause', 500);
        }
    }

    public function destroy(array $params): void
    {
        $id = (int)$params['id'];
        if ($this->pauseRepository->delete($id)) {
            $this->successResponse(['message' => 'Pause deleted successfully']);
        } else {
            $this->errorResponse('Failed to delete pause', 500);
        }
    }

    private function validatePauseLogic(array $data): ?string
    {
        if (isset($data['start_time'], $data['end_time']) && $data['end_time'] !== null) {
            if (strtotime($data['start_time']) >= strtotime($data['end_time'])) {
                return 'Start time must be before end time';
            }
        }

        $workTime = $this->workTimeRepository->findById($data['work_time_id']);
        if (!$workTime) {
            return 'Work time not found';
        }

        $pauseStart = strtotime($data['start_time']);
        $wtStart = $workTime->startTime->getTimestamp();

        if ($pauseStart < $wtStart) {
            return 'Pause start time must be after work time start time';
        }

        if (isset($data['end_time']) && $data['end_time'] !== null) {
            $pauseEnd = strtotime($data['end_time']);
            if ($workTime->endTime !== null) {
                $wtEnd = $workTime->endTime->getTimestamp();
                if ($pauseEnd > $wtEnd) {
                    return 'Pause end time must be before work time end time';
                }
            }
        }

        return null;
    }
}
