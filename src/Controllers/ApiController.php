<?php

namespace App\Controllers;

use App\Core\DateTimeHelper;

abstract class ApiController extends Controller
{
    /**
     * Zentralisierte Validierung für Pflichtfelder und Datumsformate.
     */
    protected function validateRequest(array $data, array $requiredFields, array $dateFields = []): ?array
    {
        $errors = [];

        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || $data[$field] === '') {
                $errors[$field] = "Field '$field' is required";
            }
        }

        foreach ($dateFields as $field) {
            if (isset($data[$field]) && $data[$field] !== null) {
                $formatted = DateTimeHelper::formatForDatabase($data[$field]);
                if (!$formatted) {
                    $errors[$field] = "Invalid date format for '$field'";
                } else {
                    // Wir geben das formatierte Datum zurück, falls die Validierung erfolgreich ist
                    $data[$field] = $formatted;
                }
            }
        }

        if (!empty($errors)) {
            return ['errors' => $errors];
        }

        return ['data' => $data];
    }

    protected function successResponse(mixed $data, int $statusCode = 200): void
    {
        $this->jsonResponse($data, $statusCode);
    }

    protected function errorResponse(string $message, int $statusCode = 400, array $details = []): void
    {
        $response = ['error' => $message];
        if (!empty($details)) {
            $response['details'] = $details;
        }
        $this->jsonResponse($response, $statusCode);
    }
}
