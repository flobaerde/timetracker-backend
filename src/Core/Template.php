<?php

namespace App\Core;

class Template
{
    private string $viewsPath;
    private string $layout = 'layout';
    private array $data = [];

    public function __construct(string $viewsPath)
    {
        $this->viewsPath = rtrim($viewsPath, '/');
    }

    public function setLayout(string $layout): void
    {
        $this->layout = $layout;
    }

    public function assign(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }

    public function render(string $template, array $data = []): void
    {
        $data = array_merge($this->data, $data);
        extract($data);

        ob_start();
        $templateFile = $this->viewsPath . '/' . $template . '.php';
        if (file_exists($templateFile)) {
            include $templateFile;
        } else {
            echo "Template not found: $template";
        }
        $content = ob_get_clean();

        $layoutFile = $this->viewsPath . '/layouts/' . $this->layout . '.php';
        if (file_exists($layoutFile)) {
            include $layoutFile;
        } else {
            echo $content;
        }
    }
}
