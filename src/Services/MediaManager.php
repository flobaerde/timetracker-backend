<?php

namespace App\Services;

class MediaManager
{
    private string $storagePath;

    public function __construct()
    {
        $config = require __DIR__ . '/../../config/config.php';
        $this->storagePath = rtrim($config['media_path'], '/');
        
        if (!is_dir($this->storagePath)) {
            mkdir($this->storagePath, 0755, true);
        }
    }

    public function uploadAvatar(int $userId, string $base64Image): ?string
    {
        $data = explode(',', $base64Image);
        $content = base64_decode(end($data));
        
        $filename = 'avatars/' . $userId . '_' . time() . '.jpg';
        $fullPath = $this->storagePath . '/' . $filename;

        if (!is_dir(dirname($fullPath))) {
            mkdir(dirname($fullPath), 0755, true);
        }

        if (file_put_contents($fullPath, $content)) {
            return $filename;
        }
        return null;
    }

    public function deleteFile(string $path): bool
    {
        $fullPath = $this->storagePath . '/' . $path;
        if (file_exists($fullPath)) {
            return unlink($fullPath);
        }
        return false;
    }

    public function serveFile(string $path): void
    {
        $fullPath = $this->storagePath . '/' . $path;
        if (file_exists($fullPath)) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $fullPath);
            finfo_close($finfo);

            header("Content-Type: $mimeType");
            readfile($fullPath);
            exit;
        }
        http_response_code(404);
        exit;
    }
}
