<?php

require_once __DIR__ . '/../vendor/autoload.php';

$config = require __DIR__ . '/../config/config.php';
if (isset($config['timezone'])) {
    date_default_timezone_set($config['timezone']);
}

use App\Core\Router;
use App\Controllers\Api\UserController;
use App\Controllers\Api\LocationController;
use App\Controllers\Api\WorkTimeController;
use App\Controllers\Api\PauseController;
use App\Controllers\Api\HealthController;
use App\Controllers\Api\AuthController as ApiAuthController;
use App\Controllers\Web\AuthController as WebAuthController;
use App\Controllers\Web\UserController as WebUserController;
use App\Controllers\Web\AdminController;
use App\Controllers\Web\DashboardController;
use App\Controllers\Web\NoWorkingDayController;
use App\Controllers\Web\MediaController;

$router = new Router();

// Web Routes
$router->addRoute('GET', '/weblogin', [WebAuthController::class, 'showLogin']);
$router->addRoute('POST', '/weblogin', [WebAuthController::class, 'login']);
$router->addRoute('GET', '/register', [WebAuthController::class, 'showRegister']);
$router->addRoute('POST', '/register', [WebAuthController::class, 'register']);
$router->addRoute('GET', '/weblogin/2fa', [WebAuthController::class, 'show2FA']);
$router->addRoute('POST', '/weblogin/2fa', [WebAuthController::class, 'verify2FA']);
$router->addRoute('GET', '/forgot-password', [WebAuthController::class, 'showForgotPassword']);
$router->addRoute('POST', '/forgot-password', [WebAuthController::class, 'sendResetLink']);
$router->addRoute('GET', '/reset-password/{token}', [WebAuthController::class, 'showResetPassword']);
$router->addRoute('POST', '/reset-password', [WebAuthController::class, 'resetPassword']);
$router->addRoute('GET', '/verify-email', [WebAuthController::class, 'verifyEmail']);
$router->addRoute('GET', '/setup-password', [WebAuthController::class, 'showSetupPassword']);
$router->addRoute('POST', '/setup-password', [WebAuthController::class, 'setupPassword']);
$router->addRoute('GET', '/logout', [WebAuthController::class, 'logout']);
$router->addRoute('GET', '/dashboard', [DashboardController::class, 'index']);

// NoWorkingDays Routes
$router->addRoute('GET', '/noworkingdays', [NoWorkingDayController::class, 'index']);
$router->addRoute('POST', '/noworkingdays', [NoWorkingDayController::class, 'store']);
$router->addRoute('POST', '/noworkingdays/{id}/update', [NoWorkingDayController::class, 'update']);
$router->addRoute('POST', '/noworkingdays/{id}/delete', [NoWorkingDayController::class, 'delete']);

// Export Route
$router->addRoute('GET', '/export', [DashboardController::class, 'export']);

// Media Access Route
$router->addRoute('GET', '/media/{file}', [MediaController::class, 'serve']);

// Profile Routes
$router->addRoute('GET', '/profile', [WebUserController::class, 'showProfile']);
$router->addRoute('POST', '/profile', [WebUserController::class, 'updateProfile']);
$router->addRoute('GET', '/profile/password', [WebUserController::class, 'showPasswordForm']);
$router->addRoute('POST', '/profile/password', [WebUserController::class, 'updatePassword']);
$router->addRoute('GET', '/profile/2fa', [WebUserController::class, 'show2FA']);
$router->addRoute('POST', '/profile/2fa/toggle', [WebUserController::class, 'toggle2FA']);
$router->addRoute('POST', '/profile/2fa/confirm', [WebUserController::class, 'confirm2FA']);

// Admin Routes
$router->addRoute('GET', '/admin/users', [AdminController::class, 'listUsers']);
$router->addRoute('POST', '/admin/users/{id}/approve', [AdminController::class, 'approveUser']);
$router->addRoute('POST', '/admin/users/{id}/toggle-active', [AdminController::class, 'toggleActive']);
$router->addRoute('POST', '/admin/users/{id}/delete', [AdminController::class, 'deleteUser']);

// Auth routes (API)
$router->addRoute('POST', '/api/login', [ApiAuthController::class, 'login']);
$router->addRoute('POST', '/api/refresh', [ApiAuthController::class, 'refresh']);
$router->addRoute('POST', '/api/logout', [ApiAuthController::class, 'logout']);

// GET routes
$router->addRoute('GET', '/api/health', [HealthController::class, 'check']);
$router->addRoute('GET', '/api/users', [UserController::class, 'index']);
$router->addRoute('GET', '/api/locations', [LocationController::class, 'index']);
$router->addRoute('GET', '/api/worktimes', [WorkTimeController::class, 'index']);

// WorkTime routes
$router->addRoute('POST', '/api/worktimes', [WorkTimeController::class, 'store']);
$router->addRoute('PUT', '/api/worktimes/{id}', [WorkTimeController::class, 'replace']);
$router->addRoute('PATCH', '/api/worktimes/{id}', [WorkTimeController::class, 'update']);
$router->addRoute('DELETE', '/api/worktimes/{id}', [WorkTimeController::class, 'destroy']);

// Pause routes
$router->addRoute('GET', '/api/pauses', [PauseController::class, 'index']);
$router->addRoute('POST', '/api/pauses', [PauseController::class, 'store']);
$router->addRoute('PUT', '/api/pauses/{id}', [PauseController::class, 'replace']);
$router->addRoute('PATCH', '/api/pauses/{id}', [PauseController::class, 'update']);
$router->addRoute('DELETE', '/api/pauses/{id}', [PauseController::class, 'destroy']);

$method = $_SERVER['REQUEST_METHOD'];
$uri = $_SERVER['REQUEST_URI'];

if($uri === "/index.php" || $uri === "/"){
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (isset($_SESSION['user_id'])) {
        header("Location: /dashboard");
    } else {
        header("Location: /weblogin");
    }
    exit;
}

$router->handle($method, $uri);
