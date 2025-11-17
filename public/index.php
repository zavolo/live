<?php
require_once __DIR__ . '/../vendor/autoload.php';
use App\Utils\Database;
use App\Utils\AppError;
use Bramus\Router\Router;
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();
$installedFile = __DIR__ . '/../.installed';
$isInstalled = file_exists($installedFile);
$requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$isSetupRoute = strpos($requestUri, '/setup') === 0;
if (!$isInstalled && !$isSetupRoute) {
    header('Location: /setup');
    exit;
}
if ($isSetupRoute && $isInstalled) {
    header('Location: /');
    exit;
}
if ($isInstalled) {
    try {
        Database::initialize();
    } catch (\Exception $e) {
        if (!empty($_ENV['APP_DEBUG']) && $_ENV['APP_DEBUG'] === 'true') {
            $deleteLink = '<br><br><a href="#" onclick="if(confirm(\'Удалить файл .installed и начать установку заново?\')) { window.location.href=\'/setup/reset\'; } return false;" style="color: yellow; text-decoration: underline;">Удалить .installed и переустановить</a>';
            die('Ошибка подключения к базе данных: ' . htmlspecialchars($e->getMessage()) . '<br><br>Проверьте настройки в файле .env' . $deleteLink);
        } else {
            die('Ошибка подключения к базе данных. Пожалуйста, обратитесь к администратору.');
        }
    }
}
$router = new Router();
AppError::registerHandlers();
require_once __DIR__ . '/../config/routes.php';
$router->run();