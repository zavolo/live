<?php
namespace App\Controllers;
use App\Models\StreamKey;

class AuthApiController
{
    public function authStreamKey()
    {
        $streamKey = $_REQUEST['name'] ?? '';
        if (empty($streamKey)) {
            http_response_code(403);
            echo "Missing stream key";
            exit;
        }
        if (StreamKey::validateKey($streamKey)) {
            header("HTTP/1.1 202 Accepted");
            echo "OK";
            exit;
        }
        http_response_code(403);
        echo "Forbidden";
        exit;
    }
}