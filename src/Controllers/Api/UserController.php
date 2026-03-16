<?php

namespace App\Controllers\Api;

use App\Controllers\ApiController;
use App\Repositories\UserRepository;

class UserController extends ApiController
{
    private UserRepository $userRepository;

    public function __construct()
    {
        $this->userRepository = new UserRepository();
    }

    public function index(): void
    {
        $users = $this->userRepository->findAll();
        $this->successResponse(array_map(fn($user) => $user->toArray(), $users));
    }
}
