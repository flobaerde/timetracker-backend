<?php

namespace App\Controllers;

use App\Models\WorkTime;

class WorkTimeController extends Controller
{
    public function index(): void
    {
        $worktimes = WorkTime::all();
        $this->jsonResponse($worktimes);
    }

    public function store(): void
    {
        $data = $this->getPostData();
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

        if (WorkTime::create($data)) {
            $this->jsonResponse(['message' => 'Work time created successfully'], 201);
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

        if (WorkTime::update($id, $data)) {
            $this->jsonResponse(['message' => 'Work time updated successfully']);
        } else {
            $this->jsonResponse(['error' => 'Failed to update work time'], 500);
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
