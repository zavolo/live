<?php
namespace App\Controllers;
use App\Models\User;
use App\Models\StreamKey;
use App\Models\Invite;
use App\Services\AuthService;
use App\Utils\View;

class DashboardController
{
    public function index()
    {
        $user = AuthService::getCurrentUser();
        if (!$user) {
            header('Location: /login');
            exit;
        }
        $streamKey = StreamKey::findActiveByUser($user->id);
        $rtmpUrl = "rtmp://{$_ENV['RTMP_SERVER']}:{$_ENV['RTMP_PORT']}/{$_ENV['RTMP_APP']}/";
        return View::render('dashboard/index', [
            'user' => $user,
            'streamKey' => $streamKey,
            'rtmpUrl' => $rtmpUrl
        ]);
    }
    
    public function regenerateStreamKey()
    {
        $user = AuthService::getCurrentUser();
        if (!$user) {
            header('Location: /login');
            exit;
        }
        StreamKey::regenerateForUser($user->id);
        header('Location: /dashboard');
        exit;
    }
    
    public function invites()
    {
        $user = AuthService::getCurrentUser();
        if (!$user) {
            header('Location: /login');
            exit;
        }
        $invites = Invite::findByUser($user->id);
        return View::render('dashboard/invites', [
            'invites' => $invites
        ]);
    }
    
    public function createInvite()
    {
        $user = AuthService::getCurrentUser();
        if (!$user) {
            header('Location: /login');
            exit;
        }
        $expiresInDays = $_POST['expires_in_days'] ?? 7;
        try {
            $invite = Invite::create($user->id, $expiresInDays);
            header('Location: /dashboard/invites');
            exit;
        } catch (\Exception $e) {
            return View::render('dashboard/invites', [
                'error' => 'Ошибка при создании приглашения: ' . $e->getMessage(),
                'invites' => Invite::findByUser($user->id)
            ]);
        }
    }
}