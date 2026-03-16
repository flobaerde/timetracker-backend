<?php

namespace App\Controllers\Api;

use App\Controllers\Controller;

use App\Core\Database;
use Exception;

class HealthController extends Controller
{
    public function check(): void
    {
        $status = [
            'status' => 'ok',
            'timestamp' => date('c'),
            'database' => 'ok'
        ];

        try {
            Database::getConnection();
        } catch (Exception $e) {
            $status['status'] = 'error';
            $status['database'] = 'unavailable';
        }

        $statusCode = $status['status'] === 'ok' ? 200 : 503;
        $this->jsonResponse($status, $statusCode);
    }
}
