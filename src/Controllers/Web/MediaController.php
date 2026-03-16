<?php

namespace App\Controllers\Web;

use App\Controllers\Controller;
use App\Services\MediaManager;

class MediaController extends Controller
{
    private MediaManager $mediaManager;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Zugriff nur für eingeloggte Benutzer
        if (!isset($_SESSION['user_id'])) {
            http_response_code(403);
            exit("Access denied.");
        }

        $this->mediaManager = new MediaManager();
    }

    /**
     * Serves a media file.
     * The {file} parameter might contain slashes (e.g., avatars/123.jpg).
     * Since the router uses regex, we need to handle this.
     */
    public function serve(array $params): void
    {
        $filename = $params['file'] ?? '';
        
        if (empty($filename)) {
            http_response_code(404);
            exit("File not specified.");
        }

        $this->mediaManager->serveFile($filename);
    }
}
