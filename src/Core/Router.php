<?php

namespace App\Core;

use App\Services\AuthService;

class Router
{
    private array $routes = [];
    private ?array $userContext = null;
    private AuthService $authService;

    public function __construct()
    {
        $this->authService = new AuthService();
    }

    public function addRoute(string $method, string $path, callable|array $handler): void
    {
        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'handler' => $handler
        ];
    }

    public function handle(string $method, string $uri): void
    {
        $uri = parse_url($uri, PHP_URL_PATH);
        
        // Ensure URI starts with / but doesn't end with / (unless it's just /)
        $uri = '/' . ltrim($uri, '/');
        if ($uri !== '/') {
            $uri = rtrim($uri, '/');
        }

        $uri = $this->handleCompatibility($method, $uri);

        // Check if it's an API route
        $isApiRoute = str_starts_with($uri, '/api/');

        if ($isApiRoute) {
            $apiPath = substr($uri, 4); // Remove /api
            if ($apiPath === '') $apiPath = '/';
            
            if ($apiPath !== '/health' && $apiPath !== '/login' && $apiPath !== '/refresh' && $apiPath !== '/logout') {
                if (!$this->authenticate()) {
                    http_response_code(401);
                    header('Content-Type: application/json');
                    echo json_encode(['error' => 'Unauthorized']);
                    return;
                }
            }
        }

        foreach ($this->routes as $route) {
            // Replace {param} with named capturing group. We use .+ to allow slashes in parameters.
            $pattern = preg_replace('/\{(\w+)\}/', '(?P<$1>.+)', $route['path']);
            $pattern = "#^" . $pattern . "$#";

            if ($route['method'] === $method && preg_match($pattern, $uri, $matches)) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                
                $handler = $route['handler'];
                if (is_array($handler)) {
                    [$controllerClass, $methodName] = $handler;
                    $controller = new $controllerClass();
                    if ($controller instanceof \App\Controllers\Controller) {
                        $controller->setUserContext($this->userContext);
                    }
                    $controller->$methodName($params);
                } else {
                    $handler($params);
                }
                return;
            }
        }

        if ($isApiRoute) {
            http_response_code(404);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Route not found']);
        } else {
            http_response_code(404);
            echo "404 - Seite nicht gefunden";
        }
    }

    private function handleCompatibility(string $method, string $uri): string
    {
        $oldApiRoutes = ['health', 'users', 'locations', 'worktimes', 'pauses', 'login', 'refresh', 'logout'];
        $pathParts = explode('/', ltrim($uri, '/'));
        
        if (in_array($pathParts[0], $oldApiRoutes) && !str_starts_with($uri, '/api/')) {
            $isWebRoute = false;
            foreach ($this->routes as $route) {
                if ($route['method'] === $method && !str_starts_with($route['path'], '/api/')) {
                    $pattern = preg_replace('/\{(\w+)\}/', '(?P<$1>[^/]+)', $route['path']);
                    $pattern = "#^" . $pattern . "$#";
                    if (preg_match($pattern, $uri)) {
                        $isWebRoute = true;
                        break;
                    }
                }
            }
            
            if (!$isWebRoute || ($method === 'POST' && in_array($pathParts[0], ['login', 'logout', 'refresh']))) {
                return '/api' . $uri;
            }
        }
        return $uri;
    }

    private function authenticate(): bool
    {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? '';

        if (!preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
            return false;
        }

        $token = $matches[1];
        $this->userContext = $this->authService->validateAccessToken($token);

        return $this->userContext !== null;
    }
}
