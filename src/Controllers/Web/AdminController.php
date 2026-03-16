<?php

namespace App\Controllers\Web;

use App\Controllers\Controller;
use App\Core\Template;
use App\Core\Database;
use App\Services\UserService;
use PDO;

class AdminController extends Controller
{
    private Template $template;
    private UserService $userService;

    public function __construct()
    {
        $config = require __DIR__ . '/../../../config/config.php';
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'superadmin')) {
            header("Location: /weblogin");
            exit;
        }

        $this->template = new Template(__DIR__ . '/../../../views');
        $this->template->assign('allow_registration', ($config['allow_registration'] ?? false) === true);
        $this->userService = new UserService();
    }

    public function listUsers(): void
    {
        $db = Database::getConnection();
        $stmt = $db->query("SELECT * FROM users WHERE deleted = 0 ORDER BY created_at DESC");
        $users = $stmt->fetchAll();

        $this->template->render('admin/users', [
            'users' => $users,
            'title' => 'Benutzerverwaltung'
        ]);
    }

    public function approveUser(array $params): void
    {
        $id = $params['id'];
        $db = Database::getConnection();
        
        // Benutzerdaten holen
        $stmt = $db->prepare("SELECT email, verification_token, password_hash FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        $email = $user['email'] ?? null;
        $token = $user['verification_token'] ?? null;
        $hasPassword = !empty($user['password_hash']);

        $stmt = $db->prepare("UPDATE users SET is_approved = 1 WHERE id = ?");
        $stmt->execute([$id]);
        
        if ($email) {
            if (!$hasPassword) {
                // Wenn noch kein Passwort gesetzt ist (neue Registrierung), Setup-Link senden
                if (!$token) {
                    $token = bin2hex(random_bytes(32));
                    $db->prepare("UPDATE users SET verification_token = ? WHERE id = ?")->execute([$token, $id]);
                }
                $this->userService->sendPasswordSetupEmail($email, $token);
            } else {
                // Wenn bereits ein Passwort existiert (z.B. Re-Aktivierung), nur Info senden
                $this->userService->sendAccountApprovedEmail($email);
            }
        }

        $this->redirect('/admin/users');
    }

    public function toggleActive(array $params): void
    {
        $id = $params['id'];
        $db = Database::getConnection();
        $stmt = $db->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ?");
        $stmt->execute([$id]);
        
        $this->redirect('/admin/users');
    }

    public function deleteUser(array $params): void
    {
        $id = $params['id'];
        $db = Database::getConnection();
        $stmt = $db->prepare("UPDATE users SET deleted = 1 WHERE id = ?");
        $stmt->execute([$id]);
        
        $this->redirect('/admin/users');
    }
}
