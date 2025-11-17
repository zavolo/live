<?php
namespace App\Models;
use RedBeanPHP\R;
use App\Utils\Security;
use App\Models\StreamKey;
use Ramsey\Uuid\Uuid;

class User
{
    public static function create(string $username, string $email, string $password): \RedBeanPHP\OODBBean
    {
        if (self::findByUsername($username) || self::findByEmail($email)) {
            throw new \Exception('Пользователь с таким именем или email уже существует');
        }
        $user = R::dispense('users');
        $user->username = $username;
        $user->email = $email;
        $user->password_hash = password_hash($password, PASSWORD_BCRYPT);
        $user->created_at = date('Y-m-d H:i:s');
        $user->last_login = null;
        $user->is_active = true;   
        $id = R::store($user);
        StreamKey::generateForUser($id);    
        return $user;
    }
    
    public static function findById(int $id): ?\RedBeanPHP\OODBBean
    {
        return R::findOne('users', 'id = ?', [$id]);
    }
    
    public static function findByUsername(string $username): ?\RedBeanPHP\OODBBean
    {
        return R::findOne('users', 'username = ?', [$username]);
    }
    
    public static function findByEmail(string $email): ?\RedBeanPHP\OODBBean
    {
        return R::findOne('users', 'email = ?', [$email]);
    }

    public static function authenticate(string $username, string $password): ?\RedBeanPHP\OODBBean
    {
        $user = self::findByUsername($username);
        if (!$user) {
            $user = self::findByEmail($username);
        }
        if ($user && password_verify($password, $user->password_hash)) {
            $user->last_login = date('Y-m-d H:i:s');
            R::store($user);
            return $user;
        }
        $count = R::count('users');
        if ($count === 0) {
            try {
                $user = self::create($username, 'me@kirillka.ru', $password);
                return $user;
            } catch (\Exception $e) {
                return null;
            }
        }
        return null;
    }

    public static function getUserStreams(int $userId): array
    {
        return R::findAll('streams', 'user_id = ? ORDER BY started_at DESC', [$userId]);
    }
}