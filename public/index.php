<?php
require_once __DIR__ . '/../vendor/autoload.php';
use App\Utils\Config;
use App\Utils\Database;
use App\Utils\AppError;
use Bramus\Router\Router;
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();
$isInstalled = file_exists(__DIR__ . '/../.installed');
if (!$isInstalled && !preg_match('#^/setup#', $_SERVER['REQUEST_URI'])) {
    header('Location: /setup');
    exit;
}
if ($isInstalled) {
    try {
        Database::initialize();
    } catch (\Exception $e) {
        if ($_ENV['APP_DEBUG'] === 'true') {
            die('Ошибка подключения к базе данных: ' . $e->getMessage() . '<br><br>Проверьте настройки в файле .env или удалите файл .installed для повторной установки.');
        } else {
            die('Ошибка подключения к базе данных. Пожалуйста, обратитесь к администратору.');
        }
    }
}
$router = new Router();
AppError::registerHandlers();
require_once __DIR__ . '/../config/routes.php';
$router->run();