<?php
namespace App\Utils;

class AppError
{
    public static function registerHandlers(): void
    {
        set_error_handler([self::class, 'errorHandler']);
        set_exception_handler([self::class, 'exceptionHandler']);
        register_shutdown_function([self::class, 'shutdownHandler']);
    }
    
    public static function errorHandler($level, $message, $file, $line): bool
    {
        if (!(error_reporting() & $level)) {
            return false;
        }
        throw new \ErrorException($message, 0, $level, $file, $line);
    }
    
    public static function exceptionHandler(\Throwable $exception): void
    {
        $code = $exception->getCode();
        if ($code < 100 || $code > 599) {
            $code = 500;
        }
        http_response_code($code);
        if ($_ENV['APP_DEBUG'] === 'true') {
            echo "<h1>Ошибка</h1>";
            echo "<p><strong>Сообщение:</strong> " . htmlspecialchars($exception->getMessage()) . "</p>";
            echo "<p><strong>Файл:</strong> " . htmlspecialchars($exception->getFile()) . "</p>";
            echo "<p><strong>Строка:</strong> " . htmlspecialchars($exception->getLine()) . "</p>";
            echo "<h2>Стек вызовов:</h2>";
            echo "<pre>" . htmlspecialchars($exception->getTraceAsString()) . "</pre>";
        } else {
            error_log($exception->getMessage() . ' в ' . $exception->getFile() . ' на строке ' . $exception->getLine());
            if ($code >= 500) {
                echo "Внутренняя ошибка сервера. Пожалуйста, попробуйте позже.";
            } else {
                echo "Произошла ошибка: " . htmlspecialchars($exception->getMessage());
            }
        }
    }
    
    public static function shutdownHandler(): void
    {
        $error = error_get_last();
        if ($error !== null && in_array($error['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_PARSE])) {
            self::errorHandler($error['type'], $error['message'], $error['file'], $error['line']);
        }
    }
}