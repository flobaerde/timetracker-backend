<?php

namespace App\Services;

use App\Core\Database;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use PDO;
use Exception;

class AuthService
{
    private string $secret;
    private int $accessTokenLifetime;
    private int $refreshTokenLifetime;

    public function __construct()
    {
        $config = require __DIR__ . '/../../config/config.php';
        $this->secret = $config['jwt']['secret'];
        $this->accessTokenLifetime = $config['jwt']['access_token_lifetime'];
        $this->refreshTokenLifetime = $config['jwt']['refresh_token_lifetime'];
    }

    public function authenticate(string $username, string $password): ?array
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) AND deleted = 0");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            // Check if account is active and approved
            if (!$user['is_active'] || !$user['is_approved']) {
                return null;
            }
            return $this->createTokenResponse($user);
        }

        return null;
    }

    public function refresh(string $refreshToken): ?array
    {
        $db = Database::getConnection();
        
        // Find the refresh token in database
        $stmt = $db->prepare("SELECT * FROM refresh_tokens WHERE token_hash = ? AND expires_at > NOW()");
        $stmt->execute([hash('sha256', $refreshToken)]);
        $tokenData = $stmt->fetch();

        if (!$tokenData) {
            return null;
        }

        // Delete the used refresh token (Rotation)
        $db->prepare("DELETE FROM refresh_tokens WHERE id = ?")->execute([$tokenData['id']]);

        // Get user data
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ? AND deleted = 0");
        $stmt->execute([$tokenData['user_id']]);
        $user = $stmt->fetch();

        if (!$user) {
            return null;
        }

        return $this->createTokenResponse($user);
    }

    public function logout(string $refreshToken): bool
    {
        if (empty($refreshToken)) {
            return false;
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("DELETE FROM refresh_tokens WHERE token_hash = ?");
        $stmt->execute([hash('sha256', $refreshToken)]);
        
        return $stmt->rowCount() > 0;
    }

    public function validateAccessToken(string $token): ?array
    {
        try {
            $decoded = JWT::decode($token, new Key($this->secret, 'HS256'));
            return (array) $decoded;
        } catch (Exception $e) {
            return null;
        }
    }

    private function createTokenResponse(array $user): array
    {
        $accessToken = $this->generateAccessToken($user);
        $refreshToken = $this->generateRefreshToken($user['id']);

        return [
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'expires_in' => $this->accessTokenLifetime,
            'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'first_name' => $user['first_name'],
                'last_name' => $user['last_name']
            ]
        ];
    }

    private function generateAccessToken(array $user): string
    {
        $payload = [
            'iss' => 'timer-api',
            'sub' => $user['id'],
            'username' => $user['username'],
            'first_name' => $user['first_name'],
            'last_name' => $user['last_name'],
            'iat' => time(),
            'exp' => time() + $this->accessTokenLifetime
        ];

        return JWT::encode($payload, $this->secret, 'HS256');
    }

    private function generateRefreshToken(int $userId): string
    {
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        $expiresAt = date('Y-m-d H:i:s', time() + $this->refreshTokenLifetime);

        $db = Database::getConnection();
        $stmt = $db->prepare("INSERT INTO refresh_tokens (user_id, token_hash, expires_at) VALUES (?, ?, ?)");
        $stmt->execute([$userId, $hash, $expiresAt]);

        return $token;
    }
}
