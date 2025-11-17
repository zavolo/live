<?php
namespace App\Middleware;
use App\Services\AuthService;

class AuthMiddleware
{
    /**
     * Проверяет авторизацию пользователя
     * Перенаправляет на страницу входа, если пользователь не авторизован
     */
    public static function requireAuth(): void
    {
        $user = AuthService::getCurrentUser();
        
        if (!$user) {
            header('Location: /login');
            exit;
        }
    }
    
    /**
     * Проверяет, что пользователь НЕ авторизован
     * Перенаправляет на панель управления, если пользователь уже авторизован
     */
    public static function requireGuest(): void
    {
        $user = AuthService::getCurrentUser();
        
        if ($user) {
            header('Location: /dashboard');
            exit;
        }
    }
}