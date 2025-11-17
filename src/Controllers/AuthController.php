<?php
namespace App\Controllers;
use App\Models\User;
use App\Models\Invite;
use App\Services\AuthService;
use App\Utils\View;

class AuthController
{
    public function login()
    {
        if (AuthService::isAuthenticated()) {
            header('Location: /dashboard');
            exit;
        }
        return View::render('auth/login');
    }
    
    public function a()
    {
        return View::render('auth/a');
    }

    public function authenticate()
    {
        if (AuthService::isAuthenticated()) {
            header('Location: /dashboard');
            exit;
        }
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        $user = User::authenticate($username, $password);
        if ($user) {
            $token = AuthService::generateToken($user);
            AuthService::setAuthCookie($token);
            header('Location: /dashboard');
            exit;
        } else {
            return View::render('auth/login', [
                'error' => 'Неверный логин или пароль'
            ]);
        }
    }
    
    public function register($inviteCode)
    {
        if (AuthService::isAuthenticated()) {
            header('Location: /dashboard');
            exit;
        }
        if (!Invite::isValid($inviteCode)) {
            return View::render('error', [
                'message' => 'Недействительный или просроченный код приглашения'
            ]);
        }
        return View::render('auth/register', [
            'inviteCode' => $inviteCode
        ]);
    }
    
    public function processRegistration()
    {
        if (AuthService::isAuthenticated()) {
            header('Location: /dashboard');
            exit;
        }
        $username = $_POST['username'] ?? '';
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $inviteCode = $_POST['invite_code'] ?? '';
        if ($password !== $confirmPassword) {
            return View::render('auth/register', [
                'error' => 'Пароли не совпадают',
                'inviteCode' => $inviteCode,
                'username' => $username,
                'email' => $email
            ]);
        }
        if (!Invite::isValid($inviteCode)) {
            return View::render('error', [
                'message' => 'Недействительный или просроченный код приглашения'
            ]);
        }
        try {
            $user = User::create($username, $email, $password);
            Invite::markAsUsed($inviteCode, $user->id);
            $token = AuthService::generateToken($user);
            AuthService::setAuthCookie($token);           
            header('Location: /dashboard');
            exit;
        } catch (\Exception $e) {
            return View::render('auth/register', [
                'error' => $e->getMessage(),
                'inviteCode' => $inviteCode,
                'username' => $username,
                'email' => $email
            ]);
        }
    }
    
    public function logout()
    {
        if (!AuthService::isAuthenticated()) {
            header('Location: /login');
            exit;
        }
        AuthService::clearAuthCookie();
        header('Location: /');
        exit;
    }
}