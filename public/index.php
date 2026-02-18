<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Router;
use App\Controllers\UserController;
use App\Controllers\LocationController;
use App\Controllers\WorkTimeController;
use App\Controllers\HealthController;

$router = new Router();

// GET routes
$router->addRoute('GET', '/health', [HealthController::class, 'check']);
$router->addRoute('GET', '/users', [UserController::class, 'index']);
$router->addRoute('GET', '/locations', [LocationController::class, 'index']);
$router->addRoute('GET', '/worktimes', [WorkTimeController::class, 'index']);

// WorkTime routes
$router->addRoute('POST', '/worktimes', [WorkTimeController::class, 'store']);
$router->addRoute('PATCH', '/worktimes/{id}', [WorkTimeController::class, 'update']);
$router->addRoute('DELETE', '/worktimes/{id}', [WorkTimeController::class, 'destroy']);

$method = $_SERVER['REQUEST_METHOD'];
$uri = $_SERVER['REQUEST_URI'];

$router->handle($method, $uri);
