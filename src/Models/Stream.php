<?php
namespace App\Models;
use RedBeanPHP\R;
use Ramsey\Uuid\Uuid;

class Stream
{
    public static function create(int $userId, int $streamKeyId, string $title, string $description, bool $isPublic = true): \RedBeanPHP\OODBBean
    {
        $stream = R::dispense('streams');
        $stream->user_id = $userId;
        $stream->stream_key_id = $streamKeyId;
        $stream->title = $title;
        $stream->description = $description;
        $stream->started_at = date('Y-m-d H:i:s');
        $stream->ended_at = null;
        $stream->recording_path = null;
        $stream->is_public = $isPublic;
        $stream->slug = self::generateSlug();
        R::store($stream);
        return $stream;
    }
    
    public static function findBySlug(string $slug): ?\RedBeanPHP\OODBBean
    {
        return R::findOne('streams', 'slug = ?', [$slug]);
    }
    
    public static function findActiveByKey(string $key): ?\RedBeanPHP\OODBBean
    {
        $streamKey = R::findOne('streamkeys', 'key = ? AND is_active = 1', [$key]);
        if (!$streamKey) {
            return null;
        }
        return R::findOne('streams', 'stream_key_id = ? AND ended_at IS NULL', [$streamKey->id]);
    }
    
    public static function endStream(int $streamId, string $recordingPath = null): bool
    {
        $stream = R::load('streams', $streamId);
        if (!$stream->id) {
            return false;
        }
        $stream->ended_at = date('Y-m-d H:i:s');
        if ($recordingPath) {
            $stream->recording_path = $recordingPath;
        }    
        R::store($stream);
        return true;
    }
    
    private static function generateSlug(): string
    {
        $uuid = Uuid::uuid4();
        return substr(str_replace('-', '', $uuid->toString()), 0, 15);
    }

    public static function findByUser(int $userId): array
    {
        return R::findAll('streams', 'user_id = ? ORDER BY started_at DESC', [$userId]);
    }
}