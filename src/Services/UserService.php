<?php

namespace App\Services;

use App\Core\Database;
use App\Repositories\UserRepository;
use PDO;

class UserService
{
    private array $config;
    private MailService $mailService;
    private UserRepository $userRepository;

    public function __construct(?UserRepository $userRepository = null)
    {
        $this->config = require __DIR__ . '/../../config/config.php';
        $this->mailService = new MailService();
        $this->userRepository = $userRepository ?? new UserRepository();
    }

    public function findByEmailOrUsername(string $identifier): ?\App\Entities\UserEntity
    {
        return $this->userRepository->findByEmailOrUsername($identifier);
    }

    public function updatePassword(int $userId, string $newPassword): bool
    {
        $db = Database::getConnection();
        $db->beginTransaction();

        try {
            // Aktuelles Passwort in Historie sichern
            $stmt = $db->prepare("SELECT password_hash FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $currentHash = $stmt->fetchColumn();

            if ($currentHash) {
                $stmt = $db->prepare("INSERT INTO password_history (user_id, password_hash) VALUES (?, ?)");
                $stmt->execute([$userId, $currentHash]);
            }

            // Neues Passwort setzen
            $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
            $stmt = $db->prepare("UPDATE users SET password_hash = ?, verification_token = NULL WHERE id = ?");
            $stmt->execute([$newHash, $userId]);

            // Alte Historien-Einträge löschen (optional, basierend auf config)
            $days = $this->config['password_history_days'] ?? 90;
            $db->prepare("DELETE FROM password_history WHERE user_id = ? AND created_at < DATE_SUB(NOW(), INTERVAL ? DAY)")
               ->execute([$userId, $days]);

            $db->commit();
            return true;
        } catch (\Exception $e) {
            $db->rollBack();
            return false;
        }
    }

    public function checkPasswordHistory(int $userId, string $password): bool
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT password_hash FROM password_history WHERE user_id = ?");
        $stmt->execute([$userId]);
        $history = $stmt->fetchAll(PDO::FETCH_COLUMN);

        foreach ($history as $oldHash) {
            if (password_verify($password, $oldHash)) {
                return true; // Passwort wurde bereits verwendet
            }
        }
        return false;
    }

    public function enable2FA(int $userId, string $secret): bool
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("UPDATE users SET two_factor_secret = ?, two_factor_enabled = 1 WHERE id = ?");
        return $stmt->execute([$secret, $userId]);
    }

    public function disable2FA(int $userId): bool
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("UPDATE users SET two_factor_secret = NULL, two_factor_enabled = 0 WHERE id = ?");
        return $stmt->execute([$userId]);
    }

    public function updateProfile(int $userId, array $data): bool
    {
        $db = Database::getConnection();
        $fields = [];
        $params = [];

        foreach ($data as $key => $value) {
            $fields[] = "$key = ?";
            $params[] = $value;
        }

        if (empty($fields)) {
            return true;
        }

        $params[] = $userId;
        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?";
        $stmt = $db->prepare($sql);
        return $stmt->execute($params);
    }

    public function sendVerificationEmail(string $email, string $token): bool
    {
        $subject = 'Ihre Registrierung - E-Mail bestätigen';
        
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $verificationUrl = $protocol . "://" . $host . "/verify-email?token=" . $token;

        $body = "Willkommen! Bitte bestätigen Sie Ihre E-Mail-Adresse durch Klick auf den folgenden Link: <br><br>
                 <a href=\"$verificationUrl\">$verificationUrl</a><br><br>
                 Danach wird Ihr Konto von einem Administrator geprüft.";

        return $this->mailService->send($email, $subject, $body);
    }

    public function sendPasswordSetupEmail(string $email, string $token): bool
    {
        $subject = 'Ihr Konto wurde freigegeben - Passwort festlegen';
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $setupUrl = $protocol . "://" . $host . "/setup-password?token=" . $token;

        $body = "Herzlichen Glückwunsch! Ihr Konto wurde von einem Administrator freigegeben.<br><br>" .
                 "Bitte klicken Sie auf den folgenden Link, um Ihr Passwort festzulegen und die Registrierung abzuschließen:<br>" .
                 "<a href=\"$setupUrl\">$setupUrl</a>";

        return $this->mailService->send($email, $subject, $body);
    }

    public function notifyAdminsAboutNewRegistration(string $userEmail): void
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT email FROM users WHERE role IN ('superadmin', 'admin') AND is_active = 1");
        $stmt->execute();
        $admins = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (empty($admins)) return;

        $subject = 'Neue Benutzerregistrierung zur Freigabe';
        $body = "Ein neuer Benutzer hat sich registriert und wartet auf Freigabe:<br><br>" .
                 "E-Mail: <b>" . htmlspecialchars($userEmail) . "</b><br><br>" .
                 "Bitte loggen Sie sich ein, um den Benutzer in der Benutzerverwaltung freizugeben.";

        foreach ($admins as $adminEmail) {
            if (!empty($adminEmail)) {
                $this->mailService->send($adminEmail, $subject, $body);
            }
        }
    }

    public function sendAccountApprovedEmail(string $email): bool
    {
        $subject = 'Ihr Konto wurde freigegeben';
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $loginUrl = $protocol . "://" . $host . "/weblogin";

        $body = "Ihr Konto wurde von einem Administrator freigegeben.<br><br>" .
                 "Sie können sich nun unter folgender Adresse anmelden:<br>" .
                 "<a href=\"$loginUrl\">$loginUrl</a>";

        return $this->mailService->send($email, $subject, $body);
    }

    public function sendPasswordResetEmail(string $email, string $token): bool
    {
        $subject = 'Passwort zurücksetzen';
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $resetUrl = $protocol . "://" . $host . "/reset-password/" . $token;

        $body = "Sie haben eine Anfrage zum Zurücksetzen Ihres Passworts gestellt.<br><br>" .
                 "Bitte klicken Sie auf den folgenden Link, um ein neues Passwort festzulegen. " .
                 "Dieser Link ist für 10 Minuten gültig:<br>" .
                 "<a href=\"$resetUrl\">$resetUrl</a><br><br>" .
                 "Falls Sie diese Anfrage nicht gestellt haben, können Sie diese E-Mail ignorieren.";

        return $this->mailService->send($email, $subject, $body);
    }
}
