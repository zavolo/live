<?php
namespace App\Models;
use RedBeanPHP\R;
use Ramsey\Uuid\Uuid;

class StreamKey
{
    public static function generateForUser(int $userId): \RedBeanPHP\OODBBean
    {
        $key = Uuid::uuid4()->toString();
        $streamKey = R::dispense('streamkeys');
        $streamKey->user_id = $userId;
        $streamKey->key = $key;
        $streamKey->is_active = true;
        $streamKey->created_at = date('Y-m-d H:i:s');
        $streamKey->last_used = null;
        R::store($streamKey);   
        return $streamKey;
    }
    
    public static function regenerateForUser(int $userId): \RedBeanPHP\OODBBean
    {
        $existingKeys = R::find('streamkeys', 'user_id = ?', [$userId]);
        foreach ($existingKeys as $key) {
            $key->is_active = false;
            R::store($key);
        }
        return self::generateForUser($userId);
    }
    
    public static function findActiveByUser(int $userId): ?\RedBeanPHP\OODBBean
    {
        return R::findOne('streamkeys', 'user_id = ? AND is_active = 1', [$userId]);
    }
    
    public static function validateKey(string $key): bool
    {
        $streamKey = R::findOne('streamkeys', '`key` = ? AND is_active = 1', [$key]);
        if ($streamKey) {
            $streamKey->last_used = date('Y-m-d H:i:s');
            R::store($streamKey);
            return true;
        }       
        return false;
    }
}