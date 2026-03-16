<?php

namespace App\Controllers\Api;

use App\Controllers\ApiController;
use App\Repositories\WorkTimeRepository;

class WorkTimeController extends ApiController
{
    private WorkTimeRepository $workTimeRepository;

    public function __construct()
    {
        $this->workTimeRepository = new WorkTimeRepository();
    }

    public function index(): void
    {
        $userId = $_GET['user_id'] ?? $this->userContext['sub'] ?? null;
        $sinceHours = isset($_GET['since_hours']) ? (int)$_GET['since_hours'] : null;
        
        if (!$userId) {
            $this->errorResponse('User ID is required', 400);
            return;
        }

        $worktimes = $this->workTimeRepository->findByUser((int)$userId, $sinceHours);
        
        $this->successResponse(array_map(fn($wt) => $wt->toArray(), $worktimes));
    }

    public function store(): void
    {
        $data = $this->getPostData();
        if (!isset($data['user_id'])) {
            $data['user_id'] = $this->userContext['sub'] ?? null;
        }

        $validation = $this->validateRequest($data, ['user_id', 'location_id', 'start_time'], ['start_time', 'end_time']);
        
        if (isset($validation['errors'])) {
            $this->errorResponse('Validation failed', 400, $validation['errors']);
            return;
        }

        $id = $this->workTimeRepository->create($validation['data']);
        if ($id) {
            $this->successResponse(['id' => $id, 'message' => 'Work time created successfully'], 201);
        } else {
            $this->errorResponse('Failed to create work time', 500);
        }
    }

    public function update(array $params): void
    {
        $id = (int)$params['id'];
        $data = $this->getPostData();

        if (empty($data)) {
            $this->errorResponse('No data provided', 400);
            return;
        }

        $validation = $this->validateRequest($data, [], ['start_time', 'end_time']);
        if (isset($validation['errors'])) {
            $this->errorResponse('Validation failed', 400, $validation['errors']);
            return;
        }

        if ($this->workTimeRepository->update($id, $validation['data'])) {
            $this->successResponse(['message' => 'Work time updated successfully']);
        } else {
            $this->errorResponse('Failed to update work time', 500);
        }
    }

    public function replace(array $params): void
    {
        $id = (int)$params['id'];
        $data = $this->getPostData();

        $worktime = $this->workTimeRepository->findById($id);
        if (!$worktime) {
            $this->errorResponse('Work time not found', 404);
            return;
        }

        if (!isset($data['user_id'])) {
            $data['user_id'] = $this->userContext['sub'] ?? null;
        }

        $validation = $this->validateRequest($data, ['user_id', 'location_id', 'start_time'], ['start_time', 'end_time']);
        if (isset($validation['errors'])) {
            $this->errorResponse('Validation failed', 400, $validation['errors']);
            return;
        }

        $updateData = $validation['data'];
        if (!isset($updateData['end_time'])) {
            $updateData['end_time'] = null;
        }

        if ($this->workTimeRepository->update($id, $updateData)) {
            $this->successResponse(['message' => 'Work time replaced successfully']);
        } else {
            $this->errorResponse('Failed to replace work time', 500);
        }
    }

    public function destroy(array $params): void
    {
        $id = (int)$params['id'];
        if ($this->workTimeRepository->delete($id)) {
            $this->successResponse(['message' => 'Work time deleted successfully']);
        } else {
            $this->errorResponse('Failed to delete work time', 500);
        }
    }
}
