<?php
use App\Controllers\HomeController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\StreamController;
use App\Controllers\AuthApiController;
use App\Middleware\AuthMiddleware;

$router->get('/setup/reset', function() {
    $installedFile = __DIR__ . '/../.installed';
    if (file_exists($installedFile)) {
        unlink($installedFile);
    }
    header('Location: /setup');
    exit;
});

$router->get('/setup', function() {
    $controller = new \App\Controllers\SetupController();
    echo $controller->index();
});

$router->post('/setup/install', function() {
    $controller = new \App\Controllers\SetupController();
    echo $controller->install();
});

$router->before('GET|POST', '/dashboard(/.*)?', function() {
    AuthMiddleware::requireAuth();
});

$router->get('/', function() {
    Header("Location: /login");
    exit;
});

$router->get('/login', function() {
    $controller = new AuthController();
    echo $controller->login();
});

$router->get('/a', function() {
    $controller = new AuthController();
    echo $controller->a();
});

$router->post('/login', function() {
    $controller = new AuthController();
    echo $controller->authenticate();
});

$router->get('/logout', function() {
    $controller = new AuthController();
    echo $controller->logout();
});

$router->get('/invite/{code}', function($code) {
    $controller = new AuthController();
    echo $controller->register($code);
});

$router->post('/register', function() {
    $controller = new AuthController();
    echo $controller->processRegistration();
});

$router->get('/dashboard', function() {
    $controller = new DashboardController();
    echo $controller->index();
});

$router->get('/dashboard/streams', function() {
    $controller = new StreamController();
    echo $controller->myStreams();
});

$router->get('/dashboard/stream/create', function() {
    $controller = new StreamController();
    echo $controller->createStreamForm();
});

$router->post('/dashboard/stream/create', function() {
    $controller = new StreamController();
    echo $controller->createStream();
});

$router->post('/dashboard/regenerate-key', function() {
    $controller = new DashboardController();
    echo $controller->regenerateStreamKey();
});

$router->get('/dashboard/invites', function() {
    $controller = new DashboardController();
    echo $controller->invites();
});

$router->post('/dashboard/invite/create', function() {
    $controller = new DashboardController();
    echo $controller->createInvite();
});

$router->get('/watch/{slug}', function($slug) {
    $controller = new StreamController();
    echo $controller->watchStream($slug);
});

$router->get('/stream/{slug}/playlist.m3u8', function($slug) {
    $controller = new StreamController();
    echo $controller->getStreamPlaylist($slug);
});

$router->get('/stream/{slug}/segment/{session}/{segment}', function($slug, $session, $segment) {
    $controller = new StreamController();
    echo $controller->getStreamSegment($slug, $session, $segment);
});

$router->get('/auth', function() {
    $controller = new AuthApiController();
    echo $controller->authStreamKey();
});

$router->post('/auth', function() {
    $controller = new AuthApiController();
    echo $controller->authStreamKey();
});

$router->set404(function() {
    header('HTTP/1.1 404 Not Found');
    echo '404 Страница не найдена';
});