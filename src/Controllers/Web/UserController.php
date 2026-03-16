<?php

namespace App\Controllers\Web;

use App\Controllers\Controller;
use App\Services\UserService;
use App\Services\MediaManager;
use App\Core\Template;
use App\Core\Database;
use App\Models\UserState;
use OTPHP\TOTP;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class UserController extends Controller
{
    private UserService $userService;
    private MediaManager $mediaManager;
    private Template $template;

    public function __construct()
    {
        $config = require __DIR__ . '/../../../config/config.php';
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['user_id'])) {
            header("Location: /weblogin");
            exit;
        }

        $this->userService = new UserService();
        $this->mediaManager = new MediaManager();
        $this->template = new Template(__DIR__ . '/../../../views');
        $this->template->assign('allow_registration', ($config['allow_registration'] ?? false) === true);
    }

    public function showProfile(): void
    {
        $userId = (int)$_SESSION['user_id'];
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        $userStates = UserState::findByUser($userId);
        $currentState = null;
        if (!empty($userStates)) {
            $lastState = end($userStates);
            if ($lastState['valid_to'] === null || $lastState['valid_to'] >= date('Y-m-d')) {
                $currentState = $lastState;
            }
        }

        $this->template->render('user/profile', [
            'user' => $user,
            'currentState' => $currentState,
            'title' => 'Profil bearbeiten',
            'success' => $_SESSION['flash_success'] ?? null,
            'error' => $_SESSION['flash_error'] ?? null
        ]);
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);
    }

    public function updateProfile(): void
    {
        $userId = (int)$_SESSION['user_id'];
        $data = $this->getPostData();
        
        $profileData = [
            'first_name' => trim($data['first_name'] ?? ''),
            'last_name' => trim($data['last_name'] ?? '')
        ];

        // Bundesland-Zugehörigkeit aktualisieren
        $newCounty = $data['county'] ?? null;
        if ($newCounty) {
            $userStates = UserState::findByUser($userId);
            $lastState = !empty($userStates) ? end($userStates) : null;

            if (!$lastState || $lastState['county'] !== $newCounty) {
                $today = date('Y-m-d');
                
                // Alten Zeitraum beenden
                if ($lastState && $lastState['valid_to'] === null) {
                    $db = Database::getConnection();
                    $stmt = $db->prepare("UPDATE user_states SET valid_to = ? WHERE id = ?");
                    $yesterday = date('Y-m-d', strtotime('-1 day'));
                    $stmt->execute([max($lastState['valid_from'], $yesterday), $lastState['id']]);
                }

                // Neuen Zeitraum starten
                UserState::create([
                    'user_id' => $userId,
                    'county' => $newCounty,
                    'valid_from' => $today,
                    'valid_to' => null
                ]);
            }
        }

        if (!empty($data['cropped_image'])) {
            $avatarPath = $this->mediaManager->uploadAvatar($userId, $data['cropped_image']);
            if ($avatarPath) {
                // Delete old avatar if exists
                $db = Database::getConnection();
                $stmt = $db->prepare("SELECT avatar_path FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                $oldAvatar = $stmt->fetchColumn();
                if ($oldAvatar) {
                    $this->mediaManager->deleteFile($oldAvatar);
                }
                
                $profileData['avatar_path'] = $avatarPath;
                $_SESSION['avatar_path'] = $avatarPath;
            }
        } elseif (isset($data['remove_avatar']) && $data['remove_avatar'] === '1') {
            $db = Database::getConnection();
            $stmt = $db->prepare("SELECT avatar_path FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $oldAvatar = $stmt->fetchColumn();
            if ($oldAvatar) {
                $this->mediaManager->deleteFile($oldAvatar);
            }
            $profileData['avatar_path'] = null;
            $_SESSION['avatar_path'] = null;
        }

        if ($this->userService->updateProfile($userId, $profileData)) {
            $_SESSION['flash_success'] = 'Profil erfolgreich aktualisiert.';
            $_SESSION['first_name'] = $profileData['first_name'];
            $_SESSION['last_name'] = $profileData['last_name'];
        } else {
            $_SESSION['flash_error'] = 'Fehler beim Aktualisieren des Profils.';
        }

        $this->redirect('/profile');
    }

    public function showPasswordForm(): void
    {
        $this->template->render('user/change_password', [
            'title' => 'Passwort ändern',
            'success' => $_SESSION['flash_success'] ?? null,
            'error' => $_SESSION['flash_error'] ?? null
        ]);
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);
    }

    public function updatePassword(): void
    {
        $data = $this->getPostData();
        $currentPassword = $data['current_password'] ?? '';
        $newPassword = $data['new_password'] ?? '';
        $confirmPassword = $data['confirm_password'] ?? '';

        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();

        if (!password_verify($currentPassword, $user['password_hash'])) {
            $_SESSION['flash_error'] = 'Aktuelles Passwort ist nicht korrekt.';
            $this->redirect('/profile/password');
            return;
        }

        if ($newPassword !== $confirmPassword) {
            $_SESSION['flash_error'] = 'Die neuen Passwörter stimmen nicht überein.';
            $this->redirect('/profile/password');
            return;
        }

        if ($this->userService->checkPasswordHistory($_SESSION['user_id'], $newPassword)) {
            $_SESSION['flash_error'] = 'Dieses Passwort wurde vor kurzem bereits verwendet.';
            $this->redirect('/profile/password');
            return;
        }

        if ($this->userService->updatePassword($_SESSION['user_id'], $newPassword)) {
            $_SESSION['flash_success'] = 'Passwort erfolgreich geändert.';
            $this->redirect('/profile/password');
        } else {
            $_SESSION['flash_error'] = 'Fehler beim Ändern des Passworts.';
            $this->redirect('/profile/password');
        }
    }

    public function show2FA(): void
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();

        $data = [
            'user' => $user,
            'title' => '2FA Sicherheit',
            'success' => $_SESSION['flash_success'] ?? null,
            'error' => $_SESSION['flash_error'] ?? null
        ];
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        if (!$user['two_factor_enabled']) {
            $totp = TOTP::create();
            $totp->setLabel($_SESSION['username']);
            $totp->setIssuer('Zeiterfassung');
            $secret = $totp->getSecret();
            
            $_SESSION['pending_2fa_secret'] = $secret;
            $data['qrCodeUri'] = $totp->getProvisioningUri();
            
            $renderer = new ImageRenderer(
                new RendererStyle(200),
                new SvgImageBackEnd()
            );
            $writer = new Writer($renderer);
            $qrCodeSvg = $writer->writeString($data['qrCodeUri']);
            $data['qrCodeBase64'] = 'data:image/svg+xml;base64,' . base64_encode($qrCodeSvg);
            
            $data['secret'] = $secret;
        }

        $this->template->render('user/setup_2fa', $data);
    }

    public function toggle2FA(): void
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT two_factor_enabled FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $enabled = $stmt->fetchColumn();

        if ($enabled) {
            $this->userService->disable2FA($_SESSION['user_id']);
            $_SESSION['flash_success'] = '2FA wurde deaktiviert.';
        }
        $this->redirect('/profile/2fa');
    }

    public function confirm2FA(): void
    {
        $data = $this->getPostData();
        $code = $data['code'] ?? '';
        $secret = $_SESSION['pending_2fa_secret'] ?? '';

        if (!$secret) {
            $this->redirect('/profile/2fa');
            return;
        }

        $totp = TOTP::create($secret);
        if ($totp->verify($code)) {
            $this->userService->enable2FA($_SESSION['user_id'], $secret);
            unset($_SESSION['pending_2fa_secret']);
            $_SESSION['flash_success'] = '2FA wurde erfolgreich aktiviert.';
            $this->redirect('/profile/2fa');
        } else {
            $_SESSION['flash_error'] = 'Ungültiger Code.';
            $this->redirect('/profile/2fa');
        }
    }

    private function redirectProfile(array $params = []): void
    {
        $query = http_build_query($params);
        $this->redirect('/profile' . ($query ? '?' . $query : ''));
    }
}
