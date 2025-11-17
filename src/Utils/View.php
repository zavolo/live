<?php
namespace App\Utils;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use App\Services\AuthService;

class View
{
    private static $twig = null;
    
    private static function getTwig(): Environment
    {
        if (self::$twig === null) {
            $loader = new FilesystemLoader(__DIR__ . '/../../src/Views');
            self::$twig = new Environment($loader, [
                'cache' => $_ENV['APP_ENV'] === 'production' ? __DIR__ . '/../../cache/twig' : false,
                'debug' => $_ENV['APP_DEBUG'] === 'true',
                'auto_reload' => $_ENV['APP_DEBUG'] === 'true',
            ]);
            self::$twig->addGlobal('app_name', $_ENV['APP_NAME']);
            self::$twig->addGlobal('app_url', $_ENV['APP_URL']);
            self::$twig->addGlobal('current_year', date('Y'));            
            self::$twig->addGlobal('is_authenticated', AuthService::isAuthenticated());
            self::$twig->addGlobal('current_user', AuthService::getCurrentUser());
        }
        
        return self::$twig;
    }
    
    public static function render(string $template, array $data = []): string
    {
        $twig = self::getTwig();
        
        return $twig->render($template . '.twig', $data);
    }
}