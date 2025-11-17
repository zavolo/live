<?php
namespace App\Utils;
use RedBeanPHP\R;

class Database
{
    public static function initialize()
    {
        $host = $_ENV['DB_HOST'];
        $dbname = $_ENV['DB_NAME'];
        $username = $_ENV['DB_USER'];
        $password = $_ENV['DB_PASS'];
        $dsn = "mysql:host={$host};dbname={$dbname}";
        try {
            R::setup($dsn, $username, $password);
            if ($_ENV['APP_ENV'] === 'production') {
                R::freeze(true);
            }           
            if (!R::testConnection()) {
                throw new \Exception('Не удалось подключиться к базе данных');
            }
        } catch (\Exception $e) {
            if ($_ENV['APP_DEBUG'] === 'true') {
                echo 'Ошибка подключения к базе данных: ' . $e->getMessage();
            } else {
                echo 'Ошибка подключения к базе данных. Пожалуйста, попробуйте позже.';
            }
            exit;
        }
    }
    
    public static function close()
    {
        R::close();
    }
}