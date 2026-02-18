<?php

namespace App\Controllers;

use App\Services\AuthService;

class AuthController
{
    private AuthService $authService;

    public function __construct()
    {
        $this->authService = new AuthService();
    }

    public function login(): void
    {
        $data = json_decode(file_get_contents('php://input'), true);
        $username = $data['username'] ?? '';
        $password = $data['password'] ?? '';

        $response = $this->authService->authenticate($username, $password);

        if ($response) {
            echo json_encode($response);
        } else {
            http_response_code(401);
            echo json_encode(['error' => 'Invalid credentials']);
        }
    }

    public function refresh(): void
    {
        $data = json_decode(file_get_contents('php://input'), true);
        $refreshToken = $data['refresh_token'] ?? '';

        $response = $this->authService->refresh($refreshToken);

        if ($response) {
            echo json_encode($response);
        } else {
            http_response_code(401);
            echo json_encode(['error' => 'Invalid refresh token']);
        }
    }

    public function logout(): void
    {
        $data = json_decode(file_get_contents('php://input'), true);
        $refreshToken = $data['refresh_token'] ?? '';

        if ($this->authService->logout($refreshToken)) {
            echo json_encode(['message' => 'Logged out successfully']);
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid refresh token or already logged out']);
        }
    }
}
