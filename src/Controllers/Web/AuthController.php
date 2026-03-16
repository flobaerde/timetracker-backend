<?php

namespace App\Controllers\Web;

use App\Controllers\Controller;
use App\Services\AuthService;
use App\Services\UserService;
use App\Core\Template;
use App\Core\Database;
use OTPHP\TOTP;

class AuthController extends Controller
{
    private AuthService $authService;
    private UserService $userService;
    private Template $template;
    private array $config;

    public function __construct()
    {
        $this->config = require __DIR__ . '/../../../config/config.php';
        $this->authService = new AuthService();
        $this->userService = new UserService();
        $this->template = new Template(__DIR__ . '/../../../views');
        $this->template->assign('allow_registration', ($this->config['allow_registration'] ?? false) === true);
        $this->template->assign('allow_password_reset', ($this->config['allow_password_reset'] ?? false) === true);
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public function showLogin(): void
    {
        if (isset($_SESSION['user_id']) && !isset($_SESSION['2fa_pending'])) {
            $this->redirect('/dashboard');
        }
        $this->template->render('auth/login');
    }

    public function showRegister(): void
    {
        if (($this->config['allow_registration'] ?? false) !== true) {
            $this->redirect('/weblogin');
        }
        $this->template->render('auth/register');
    }

    public function register(): void
    {
        if (($this->config['allow_registration'] ?? false) !== true) {
            $this->redirect('/weblogin');
        }
        $data = $this->getPostData();
        $email = $data['email'] ?? '';
        $username = $data['username'] ?? '';
        $firstName = $data['first_name'] ?? '';
        $lastName = $data['last_name'] ?? '';

        if (empty($email) || empty($username)) {
            $this->template->render('auth/register', ['error' => 'Bitte füllen Sie alle Pflichtfelder aus.']);
            return;
        }

        $db = Database::getConnection();
        
        // Check if user exists
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
        $stmt->execute([$email, $username]);
        if ($stmt->fetch()) {
            $this->template->render('auth/register', ['error' => 'Benutzername oder E-Mail bereits vergeben.']);
            return;
        }

        $token = bin2hex(random_bytes(32));
        $stmt = $db->prepare("INSERT INTO users (email, username, first_name, last_name, verification_token, is_active, email_verified, is_approved) VALUES (?, ?, ?, ?, ?, 1, 0, 0)");
        
        if ($stmt->execute([$email, $username, $firstName, $lastName, $token])) {
            $this->userService->sendVerificationEmail($email, $token);
            $this->template->render('auth/register', ['success' => 'Registrierung erfolgreich. Bitte bestätigen Sie Ihre E-Mail-Adresse durch den Link in der E-Mail. Ihr Konto muss danach von einem Administrator freigegeben werden.']);
        } else {
            $this->template->render('auth/register', ['error' => 'Fehler bei der Registrierung.']);
        }
    }

    public function login(): void
    {
        $data = $this->getPostData();
        $username = $data['username'] ?? '';
        $password = $data['password'] ?? '';

        $user = $this->userService->findByEmailOrUsername($username);

        if ($user && password_verify($password, $user->passwordHash)) {
            if (!$user->isActive || !$user->isApproved) {
                $this->template->render('auth/login', ['error' => 'Konto ist nicht aktiv oder wurde noch nicht freigegeben.']);
                return;
            }

            $_SESSION['temp_user_id'] = $user->id;

            if ($user->twoFactorEnabled) {
                $_SESSION['2fa_pending'] = true;
                $this->redirect('/weblogin/2fa');
            } else {
                $this->completeLogin($user);
            }
        } else {
            $this->template->render('auth/login', ['error' => 'Ungültige Anmeldedaten.']);
        }
    }

    public function show2FA(): void
    {
        if (!isset($_SESSION['2fa_pending'])) {
            $this->redirect('/weblogin');
        }
        $this->template->render('auth/2fa');
    }

    public function verify2FA(): void
    {
        if (!isset($_SESSION['2fa_pending']) || !isset($_SESSION['temp_user_id'])) {
            $this->redirect('/weblogin');
        }

        $data = $this->getPostData();
        $code = $data['code'] ?? '';

        $userRepository = new \App\Repositories\UserRepository();
        $user = $userRepository->findById((int)$_SESSION['temp_user_id']);

        if ($user && $user->twoFactorSecret) {
            $totp = TOTP::create($user->twoFactorSecret);
            if ($totp->verify($code)) {
                unset($_SESSION['2fa_pending']);
                $this->completeLogin($user);
                return;
            }
        }
        
        $this->template->render('auth/2fa', ['error' => 'Ungültiger 2FA-Code.']);
    }

    public function verifyEmail(): void
    {
        $token = $_GET['token'] ?? '';
        if (empty($token)) {
            $this->template->render('auth/login', ['error' => 'Ungültiger Verifizierungs-Token.']);
            return;
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT id, email FROM users WHERE verification_token = ? AND email_verified = 0");
        $stmt->execute([$token]);
        $user = $stmt->fetch();

        if ($user) {
            $stmt = $db->prepare("UPDATE users SET email_verified = 1 WHERE id = ?");
            $stmt->execute([$user['id']]);
            
            $this->userService->notifyAdminsAboutNewRegistration($user['email']);
            
            $this->template->render('auth/verify_success', ['message' => 'E-Mail erfolgreich bestätigt.']);
        } else {
            $this->template->render('auth/login', ['error' => 'Der Verifizierungs-Link ist ungültig oder wurde bereits verwendet.']);
        }
    }

    public function showSetupPassword(): void
    {
        $token = $_GET['token'] ?? '';
        if (empty($token)) {
            $this->redirect('/weblogin');
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT id FROM users WHERE verification_token = ? AND is_approved = 1 AND password_hash IS NULL");
        $stmt->execute([$token]);
        $user = $stmt->fetch();

        if (!$user) {
            $this->template->render('auth/login', ['error' => 'Ungültiger oder abgelaufener Link zum Passwort-Setup.']);
            return;
        }

        $this->template->render('auth/setup_password', ['token' => $token]);
    }

    public function setupPassword(): void
    {
        $data = $this->getPostData();
        $token = $data['token'] ?? '';
        $password = $data['password'] ?? '';
        $confirm = $data['confirm_password'] ?? '';

        if (empty($token) || empty($password)) {
            $this->template->render('auth/setup_password', ['token' => $token, 'error' => 'Bitte geben Sie ein Passwort ein.']);
            return;
        }

        if ($password !== $confirm) {
            $this->template->render('auth/setup_password', ['token' => $token, 'error' => 'Die Passwörter stimmen nicht überein.']);
            return;
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT id FROM users WHERE verification_token = ? AND is_approved = 1 AND password_hash IS NULL");
        $stmt->execute([$token]);
        $user = $stmt->fetch();

        if (!$user) {
            $this->template->render('auth/login', ['error' => 'Ungültiger oder abgelaufener Link zum Passwort-Setup.']);
            return;
        }

        if ($this->userService->updatePassword($user['id'], $password)) {
            $this->template->render('auth/login', ['success' => 'Passwort erfolgreich gesetzt. Sie können sich nun anmelden.']);
        } else {
            $this->template->render('auth/setup_password', ['token' => $token, 'error' => 'Fehler beim Speichern des Passworts.']);
        }
    }

    private function completeLogin(\App\Entities\UserEntity $user): void
    {
        $_SESSION['user_id'] = $user->id;
        $_SESSION['username'] = $user->username;
        $_SESSION['role'] = $user->role?->value;
        $_SESSION['avatar_path'] = $user->avatarPath;
        $_SESSION['first_name'] = $user->firstName;
        $_SESSION['last_name'] = $user->lastName;
        $_SESSION['email'] = $user->email;
        unset($_SESSION['temp_user_id']);
        $this->redirect('/dashboard');
    }

    public function logout(): void
    {
        session_destroy();
        $this->redirect('/weblogin');
    }

    public function showForgotPassword(): void
    {
        if (($this->config['allow_password_reset'] ?? false) !== true) {
            $this->redirect('/weblogin');
        }
        $this->template->render('auth/forgot_password');
    }

    public function sendResetLink(): void
    {
        if (($this->config['allow_password_reset'] ?? false) !== true) {
            $this->redirect('/weblogin');
        }

        $data = $this->getPostData();
        $identifier = $data['username'] ?? '';

        if (!empty($identifier)) {
            $user = $this->userService->findByEmailOrUsername($identifier);
            if ($user && $user->email && !$user->deleted) {
                // Generate token
                $token = bin2hex(random_bytes(32));
                $tokenHash = hash('sha256', $token);
                $expiresAt = (new \DateTimeImmutable('+10 minutes'))->format('Y-m-d H:i:s');

                $userRepo = new \App\Repositories\UserRepository();
                $userRepo->deletePasswordResetTokens($user->id);
                $userRepo->storePasswordResetToken($user->id, $tokenHash, $expiresAt);

                $this->userService->sendPasswordResetEmail($user->email, $token);
            }
        }

        // Always show the same info message for security
        $this->template->render('auth/password_reset_info');
    }

    public function showResetPassword(array $params): void
    {
        if (($this->config['allow_password_reset'] ?? false) !== true) {
            $this->redirect('/weblogin');
        }

        $token = $params['token'] ?? '';
        $tokenHash = hash('sha256', $token);
        $userRepo = new \App\Repositories\UserRepository();
        $user = $userRepo->findUserByResetToken($tokenHash);

        if (!$user) {
            $this->template->render('auth/login', ['error' => 'Der Link zum Zurücksetzen des Passworts ist ungültig oder abgelaufen.']);
            return;
        }

        $this->template->render('auth/reset_password', ['token' => $token]);
    }

    public function resetPassword(): void
    {
        if (($this->config['allow_password_reset'] ?? false) !== true) {
            $this->redirect('/weblogin');
        }

        $data = $this->getPostData();
        $token = $data['token'] ?? '';
        $password = $data['password'] ?? '';
        $passwordConfirm = $data['password_confirm'] ?? '';

        if ($password !== $passwordConfirm) {
            $this->template->render('auth/reset_password', ['token' => $token, 'error' => 'Die Passwörter stimmen nicht überein.']);
            return;
        }

        $tokenHash = hash('sha256', $token);
        $userRepo = new \App\Repositories\UserRepository();
        $user = $userRepo->findUserByResetToken($tokenHash);

        if (!$user) {
            $this->template->render('auth/login', ['error' => 'Der Link zum Zurücksetzen des Passworts ist ungültig oder abgelaufen.']);
            return;
        }

        if ($this->userService->updatePassword($user->id, $password)) {
            $userRepo->deletePasswordResetTokens($user->id);
            $this->template->render('auth/login', ['success' => 'Passwort erfolgreich zurückgesetzt. Sie können sich nun anmelden.']);
        } else {
            $this->template->render('auth/reset_password', ['token' => $token, 'error' => 'Fehler beim Zurücksetzen des Passworts.']);
        }
    }
}
