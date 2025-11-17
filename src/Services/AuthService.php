<?php
namespace App\Services;
use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class AuthService
{
    private static $cookieName = 'auth_token';
    public static function generateToken($user): string
    {
        $issuedAt = time();
        $expiresAt = $issuedAt + 3600 * 24;
        $payload = [
            'iss' => $_ENV['APP_URL'],
            'aud' => $_ENV['APP_URL'],
            'iat' => $issuedAt,
            'exp' => $expiresAt,
            'data' => [
                'id' => $user->id,
                'username' => $user->username
            ]
        ];
        return JWT::encode($payload, $_ENV['JWT_SECRET'], 'HS256');
    }
    
    public static function validateToken(string $token)
    {
        try {
            $decoded = JWT::decode($token, new Key($_ENV['JWT_SECRET'], 'HS256'));
            if (time() > $decoded->exp) {
                return null;
            }       
            return $decoded->data;
        } catch (\Exception $e) {
            return null;
        }
    }
    
    public static function setAuthCookie(string $token): void
    {
        $secure = $_ENV['APP_ENV'] === 'production';
        $httpOnly = true;
        setcookie(self::$cookieName, $token, [
            'expires' => time() + 3600 * 24,
            'path' => '/',
            'domain' => '',
            'secure' => $secure,
            'httponly' => $httpOnly,
            'samesite' => 'Strict'
        ]);
    }
    
    public static function clearAuthCookie(): void
    {
        setcookie(self::$cookieName, '', [
            'expires' => time() - 3600,
            'path' => '/',
            'domain' => '',
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Strict'
        ]);
    }
    
    public static function getCurrentUser()
    {
        $token = $_COOKIE[self::$cookieName] ?? null;
        if (!$token) {
            return null;
        }
        $userData = self::validateToken($token);
        if (!$userData) {
            return null;
        }       
        return User::findById($userData->id);
    }
    
    public static function isAuthenticated(): bool
    {
        return self::getCurrentUser() !== null;
    }
    
    public static function requireAuth(): void
    {
        if (!self::isAuthenticated()) {
            header('Location: /login');
            exit;
        }
    }
}