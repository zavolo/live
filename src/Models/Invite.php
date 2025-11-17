<?php
namespace App\Models;
use RedBeanPHP\R;
use Ramsey\Uuid\Uuid;

class Invite
{
    public static function create(int $createdBy, int $expiresInDays = 7): \RedBeanPHP\OODBBean
    {
        $invite = R::dispense('invites');
        $invite->code = Uuid::uuid4()->toString();
        $invite->created_by = $createdBy;
        $invite->used_by = null;
        $invite->created_at = date('Y-m-d H:i:s');
        $invite->expires_at = date('Y-m-d H:i:s', strtotime("+{$expiresInDays} days"));
        $invite->is_used = false;
        R::store($invite);
        return $invite;
    }
    
    public static function findByCode(string $code): ?\RedBeanPHP\OODBBean
    {
        return R::findOne('invites', 'code = ?', [$code]);
    }
    
    public static function isValid(string $code): bool
    {
        $invite = self::findByCode($code);
        if (!$invite) {
            return false;
        }
        if ($invite->is_used) {
            return false;
        }
        if (strtotime($invite->expires_at) < time()) {
            return false;
        }
        return true;
    }
    
    public static function markAsUsed(string $code, int $userId): bool
    {
        $invite = self::findByCode($code);
        if (!$invite || $invite->is_used) {
            return false;
        }
        $invite->is_used = true;
        $invite->used_by = $userId;
        R::store($invite);       
        return true;
    }
    
    public static function findByUser(int $userId): array
    {
        return R::findAll('invites', 'created_by = ?', [$userId]);
    }
}