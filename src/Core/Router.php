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

        if ($uri !== '/health' && $uri !== '/login' && $uri !== '/refresh' && $uri !== '/logout') {
            if (!$this->authenticate()) {
                http_response_code(401);
                echo json_encode(['error' => 'Unauthorized']);
                return;
            }
        }

        foreach ($this->routes as $route) {
            $pattern = preg_replace('/\{(\w+)\}/', '(?P<$1>[^/]+)', $route['path']);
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

        http_response_code(404);
        echo json_encode(['error' => 'Route not found']);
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
