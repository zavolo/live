<?php
namespace App\Controllers;
use App\Models\User;
use App\Models\Stream;
use App\Models\StreamKey;
use App\Services\AuthService;
use App\Utils\View;

class StreamController
{
    public function watchStream($slug)
    {
        $stream = Stream::findBySlug($slug);
        if (!$stream) {
            return View::render('error', [
                'message' => 'Трансляция не найдена'
            ]);
        }
        if (!$stream->is_public) {
            $currentUser = AuthService::getCurrentUser();   
            if (!$currentUser || $currentUser->id !== $stream->user_id) {
                return View::render('error', [
                    'message' => 'У вас нет доступа к этой трансляции'
                ]);
            }
        }
        $user = User::findById($stream->user_id);
        if ($stream->ended_at) {
            return View::render('stream/ended', [
                'stream' => $stream,
                'user' => $user
            ]);
        }
        $streamKey = StreamKey::findActiveByUser($stream->user_id);
        if (!$streamKey) {
            return View::render('error', [
                'message' => 'Ключ трансляции не найден'
            ]);
        }
        $sessionId = session_id();
        $token = hash_hmac('sha256', $streamKey->key . $sessionId, $_ENV['HLS_SECRET']);
        $hlsUrl = "/stream/{$slug}/playlist.m3u8?token={$token}&sid={$sessionId}";
        return View::render('stream/watch', [
            'stream' => $stream,
            'user' => $user,
            'hlsUrl' => $hlsUrl
        ]);
    }
    
    public function getStreamPlaylist($slug)
    {
        $stream = Stream::findBySlug($slug);
        if (!$stream) {
            header('HTTP/1.0 404 Not Found');
            exit('Трансляция не найдена');
        }
        if (!$stream->is_public) {
            $currentUser = AuthService::getCurrentUser();   
            if (!$currentUser || $currentUser->id !== $stream->user_id) {
                header('HTTP/1.0 403 Forbidden');
                exit('Доступ запрещён');
            }
        }
        $streamKey = StreamKey::findActiveByUser($stream->user_id);
        if (!$streamKey) {
            header('HTTP/1.0 404 Not Found');
            exit('Ключ трансляции не найден');
        }
        
        $sessionId = isset($_GET['sid']) && !empty($_GET['sid']) ? $_GET['sid'] : session_id();
        $providedToken = $_GET['token'] ?? '';
        $expectedToken = hash_hmac('sha256', $streamKey->key . $sessionId, $_ENV['HLS_SECRET']);
        
        if ($providedToken !== $expectedToken) {
            header('HTTP/1.0 403 Forbidden');
            exit('Доступ запрещён');
        }
        
        $rtmpServer = $_ENV['RTMP_SERVER'];
        $hlsPath = $_ENV['HLS_PATH'] . $streamKey->key . '/index.m3u8';
        $playlistUrl = "http://{$rtmpServer}{$hlsPath}";
        
        $playlist = @file_get_contents($playlistUrl);
        if ($playlist === false) {
            // При ошибке загрузки плейлиста возвращаем соответствующий HTTP заголовок
            header('HTTP/1.0 503 Service Unavailable');
            header('Retry-After: 3'); // Предложить клиенту повторить через 3 секунды
            exit('Трансляция временно недоступна или еще не началась');
        }
        
        $baseUrl = "/stream/{$slug}/segment/{$sessionId}/";
        $token = $providedToken;
        
        // Улучшенное регулярное выражение для более точного поиска TS файлов
        $playlist = preg_replace_callback('/^([^#][^\/\n]*\.ts)$/m', function($matches) use ($baseUrl, $token, $sessionId) {
            return $baseUrl . urlencode($matches[1]) . "?token={$token}&sid={$sessionId}";
        }, $playlist);
        
        header('Content-Type: application/vnd.apple.mpegurl');
        header('Cache-Control: no-cache, no-store, must-revalidate'); // Отключаем кеширование для плейлистов
        header('Pragma: no-cache');
        header('Expires: 0');
        echo $playlist;
        exit;
    }      
    
    public function getStreamSegment($slug, $sessionId, $segmentName)
    {
        // Улучшенная проверка имени сегмента
        if (!preg_match('/^[a-zA-Z0-9_\-\.]+\.ts$/', $segmentName)) {
            header('HTTP/1.0 400 Bad Request');
            exit('Некорректное имя сегмента');
        }
        
        $stream = Stream::findBySlug($slug);
        if (!$stream) {
            header('HTTP/1.0 404 Not Found');
            exit('Трансляция не найдена');
        }
        
        if (!$stream->is_public) {
            $currentUser = AuthService::getCurrentUser();   
            if (!$currentUser || $currentUser->id !== $stream->user_id) {
                header('HTTP/1.0 403 Forbidden');
                exit('Доступ запрещён');
            }
        }
        
        $streamKey = StreamKey::findActiveByUser($stream->user_id);
        if (!$streamKey) {
            header('HTTP/1.0 404 Not Found');
            exit('Ключ трансляции не найден');
        }
        
        $providedToken = $_GET['token'] ?? '';
        $expectedToken = hash_hmac('sha256', $streamKey->key . $sessionId, $_ENV['HLS_SECRET']);
        
        if ($providedToken !== $expectedToken) {
            header('HTTP/1.0 403 Forbidden');
            exit('Доступ запрещён');
        }
        
        $rtmpServer = $_ENV['RTMP_SERVER'];
        $segmentPath = $_ENV['HLS_PATH'] . $streamKey->key . '/' . $segmentName;
        $segmentUrl = "http://{$rtmpServer}{$segmentPath}";
        
        // Используем контекст потока для обработки ошибок и установки таймаута
        $context = stream_context_create([
            'http' => [
                'timeout' => 5, // 5-секундный таймаут
                'ignore_errors' => true
            ]
        ]);
        
        $segment = @file_get_contents($segmentUrl, false, $context);
        
        // Проверяем HTTP-код ответа
        if (isset($http_response_header[0])) {
            $responseCode = substr($http_response_header[0], 9, 3);
            if ($responseCode !== '200') {
                header('HTTP/1.0 ' . $responseCode . ' Error');
                exit('Ошибка при получении сегмента: ' . $responseCode);
            }
        }
        
        if ($segment === false) {
            header('HTTP/1.0 404 Not Found');
            exit('Сегмент видео не найден');
        }
        
        header('Content-Type: video/mp2t');
        header('Content-Length: ' . strlen($segment));
        // Кешируем сегменты, так как они не меняются
        header('Cache-Control: public, max-age=86400');
        echo $segment;
        exit;
    }    
    
    public function myStreams()
    {
        $user = AuthService::getCurrentUser();
        if (!$user) {
            header('Location: /login');
            exit;
        }
        $streams = Stream::findByUser($user->id);
        $rtmpServer = $_ENV['RTMP_SERVER']."/".$_ENV['RTMP_APP'];
        $streamKey = StreamKey::findActiveByUser($user->id);
        
        // Проверка наличия ключа
        $key = $streamKey ? $streamKey->key : null;
        
        return View::render('stream/my-streams', [
            'streams' => $streams,
            'rtmp_server' => $rtmpServer,
            'stream_key' => $key
        ]);
    }
    
    public function createStreamForm()
    {
        $user = AuthService::getCurrentUser();
        if (!$user) {
            header('Location: /login');
            exit;
        }
        return View::render('stream/create');
    }
    
    public function createStream()
    {
        $user = AuthService::getCurrentUser();
        if (!$user) {
            header('Location: /login');
            exit;
        }
        $title = $_POST['title'] ?? '';
        $description = $_POST['description'] ?? '';
        $isPublic = isset($_POST['is_public']);
        if (empty($title)) {
            return View::render('stream/create', [
                'error' => 'Название трансляции обязательно',
                'description' => $description,
                'isPublic' => $isPublic
            ]);
        }
        $streamKey = StreamKey::findActiveByUser($user->id);
        if (!$streamKey) {
            $streamKey = StreamKey::generateForUser($user->id);
        }
        try {
            $stream = Stream::create(
                $user->id,
                $streamKey->id,
                $title,
                $description,
                $isPublic
            );           
            header('Location: /dashboard/streams');
            exit;
        } catch (\Exception $e) {
            return View::render('stream/create', [
                'error' => 'Ошибка при создании трансляции: ' . $e->getMessage(),
                'title' => $title,
                'description' => $description,
                'isPublic' => $isPublic
            ]);
        }
    }
}