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
    Database::initialize();
}
$router = new Router();
AppError::registerHandlers();
require_once __DIR__ . '/../config/routes.php';
$router->run();