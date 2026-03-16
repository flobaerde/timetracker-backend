<?php

namespace App\Controllers\Api;

use App\Controllers\Controller;
use App\Services\AuthService;

class AuthController extends Controller
{
    private AuthService $authService;

    public function __construct()
    {
        $this->authService = new AuthService();
    }

    public function login(): void
    {
        $data = $this->getPostData();
        $username = $data['username'] ?? '';
        $password = $data['password'] ?? '';

        $response = $this->authService->authenticate($username, $password);

        if ($response) {
            $this->jsonResponse($response);
        } else {
            $this->jsonResponse(['error' => 'Invalid credentials'], 401);
        }
    }

    public function refresh(): void
    {
        $data = $this->getPostData();
        $refreshToken = $data['refresh_token'] ?? '';

        $response = $this->authService->refresh($refreshToken);

        if ($response) {
            $this->jsonResponse($response);
        } else {
            $this->jsonResponse(['error' => 'Invalid refresh token'], 401);
        }
    }

    public function logout(): void
    {
        $data = $this->getPostData();
        $refreshToken = $data['refresh_token'] ?? '';

        if ($this->authService->logout($refreshToken)) {
            $this->jsonResponse(['message' => 'Logged out successfully']);
        } else {
            $this->jsonResponse(['error' => 'Invalid refresh token or already logged out'], 400);
        }
    }
}
