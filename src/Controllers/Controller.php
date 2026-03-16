<?php

namespace App\Controllers;

abstract class Controller
{
    protected ?array $userContext = null;

    public function setUserContext(?array $userContext): void
    {
        $this->userContext = $userContext;
    }

    protected function jsonResponse(mixed $data, int $statusCode = 200): void
    {
        header('Content-Type: application/json');
        http_response_code($statusCode);
        echo json_encode($data);
    }

    protected function getPostData(): array
    {
        if (!empty($_POST)) {
            return $_POST;
        }
        return json_decode(file_get_contents('php://input'), true) ?? [];
    }

    protected function redirect(string $url): void
    {
        header("Location: $url");
        exit;
    }
}
