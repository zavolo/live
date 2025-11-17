<?php
namespace App\Controllers;
use App\Utils\View;
use RedBeanPHP\R;
use Ramsey\Uuid\Uuid;

class SetupController
{
    private function isInstalled(): bool
    {
        return file_exists(__DIR__ . '/../../.installed');
    }

    public function index()
    {
        if ($this->isInstalled()) {
            header('Location: /');
            exit;
        }
        $envData = [
            'db_host' => $_ENV['DB_HOST'] ?? 'localhost',
            'db_name' => $_ENV['DB_NAME'] ?? 'live',
            'db_user' => $_ENV['DB_USER'] ?? 'root',
            'db_pass' => $_ENV['DB_PASS'] ?? ''
        ];
        return View::render('setup/index', $envData);
    }

    public function install()
    {
        if ($this->isInstalled()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Установка уже выполнена']);
            exit;
        }
        header('Content-Type: application/json');
        $dbHost = $_POST['db_host'] ?? '';
        $dbName = $_POST['db_name'] ?? '';
        $dbUser = $_POST['db_user'] ?? '';
        $dbPass = $_POST['db_pass'] ?? '';
        $adminUsername = $_POST['admin_username'] ?? '';
        $adminEmail = $_POST['admin_email'] ?? '';
        $adminPassword = $_POST['admin_password'] ?? '';
        if (empty($dbHost) || empty($dbName) || empty($dbUser) || empty($adminUsername) || empty($adminEmail) || empty($adminPassword)) {
            echo json_encode(['success' => false, 'message' => 'Все поля обязательны для заполнения']);
            exit;
        }
        try {
            $this->updateEnvFile($dbHost, $dbName, $dbUser, $dbPass);
            $dsn = "mysql:host={$dbHost}";
            try {
                R::setup($dsn, $dbUser, $dbPass);
            } catch (\Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Не удалось подключиться к MySQL. Проверьте данные для подключения: ' . $e->getMessage()]);
                exit;
            }
            try {
                R::exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            } catch (\Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Не удалось создать базу данных. Проверьте права пользователя: ' . $e->getMessage()]);
                exit;
            }
            R::close();
            $dsn = "mysql:host={$dbHost};dbname={$dbName}";
            R::setup($dsn, $dbUser, $dbPass);
            $sqlSchema = "
            CREATE TABLE IF NOT EXISTS `users` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `username` VARCHAR(50) NOT NULL UNIQUE,
              `email` VARCHAR(100) NOT NULL UNIQUE,
              `password_hash` VARCHAR(255) NOT NULL,
              `created_at` DATETIME NOT NULL,
              `last_login` DATETIME DEFAULT NULL,
              `is_active` TINYINT(1) NOT NULL DEFAULT 1,
              PRIMARY KEY (`id`),
              INDEX `idx_username` (`username`),
              INDEX `idx_email` (`email`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS `streamkeys` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `user_id` INT UNSIGNED NOT NULL,
              `key` VARCHAR(255) NOT NULL UNIQUE,
              `is_active` TINYINT(1) NOT NULL DEFAULT 1,
              `created_at` DATETIME NOT NULL,
              `last_used` DATETIME DEFAULT NULL,
              PRIMARY KEY (`id`),
              INDEX `idx_user_id` (`user_id`),
              INDEX `idx_key` (`key`),
              INDEX `idx_active` (`is_active`),
              FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS `streams` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `user_id` INT UNSIGNED NOT NULL,
              `stream_key_id` INT UNSIGNED NOT NULL,
              `title` VARCHAR(255) NOT NULL,
              `description` TEXT DEFAULT NULL,
              `slug` VARCHAR(50) NOT NULL UNIQUE,
              `started_at` DATETIME NOT NULL,
              `ended_at` DATETIME DEFAULT NULL,
              `recording_path` VARCHAR(500) DEFAULT NULL,
              `is_public` TINYINT(1) NOT NULL DEFAULT 1,
              PRIMARY KEY (`id`),
              INDEX `idx_user_id` (`user_id`),
              INDEX `idx_stream_key_id` (`stream_key_id`),
              INDEX `idx_slug` (`slug`),
              INDEX `idx_started_at` (`started_at`),
              FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
              FOREIGN KEY (`stream_key_id`) REFERENCES `streamkeys`(`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS `invites` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `code` VARCHAR(36) NOT NULL UNIQUE,
              `created_by` INT UNSIGNED NOT NULL,
              `used_by` INT UNSIGNED DEFAULT NULL,
              `created_at` DATETIME NOT NULL,
              `expires_at` DATETIME NOT NULL,
              `is_used` TINYINT(1) NOT NULL DEFAULT 0,
              PRIMARY KEY (`id`),
              INDEX `idx_code` (`code`),
              INDEX `idx_created_by` (`created_by`),
              INDEX `idx_used_by` (`used_by`),
              INDEX `idx_expires_at` (`expires_at`),
              INDEX `idx_is_used` (`is_used`),
              FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE CASCADE,
              FOREIGN KEY (`used_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ";
            R::exec($sqlSchema);
            $user = R::dispense('users');
            $user->username = $adminUsername;
            $user->email = $adminEmail;
            $user->password_hash = password_hash($adminPassword, PASSWORD_BCRYPT);
            $user->created_at = date('Y-m-d H:i:s');
            $user->is_active = true;
            $userId = R::store($user);
            $streamKey = R::dispense('streamkeys');
            $streamKey->user_id = $userId;
            $streamKey->key = Uuid::uuid4()->toString();
            $streamKey->is_active = true;
            $streamKey->created_at = date('Y-m-d H:i:s');
            R::store($streamKey);
            file_put_contents(__DIR__ . '/../../.installed', date('Y-m-d H:i:s'));
            echo json_encode([
                'success' => true,
                'message' => 'Установка успешно завершена! Перенаправление...',
                'redirect' => '/login'
            ]);
        } catch (\Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => 'Ошибка установки: ' . $e->getMessage()
            ]);
        }
    }

    private function updateEnvFile(string $dbHost, string $dbName, string $dbUser, string $dbPass): void
    {
        $envPath = __DIR__ . '/../../.env';
        if (!file_exists($envPath)) {
            return;
        }
        $envContent = file_get_contents($envPath);
        $envContent = preg_replace('/DB_HOST=.*/', "DB_HOST={$dbHost}", $envContent);
        $envContent = preg_replace('/DB_NAME=.*/', "DB_NAME={$dbName}", $envContent);
        $envContent = preg_replace('/DB_USER=.*/', "DB_USER={$dbUser}", $envContent);
        $envContent = preg_replace('/DB_PASS=.*/', "DB_PASS={$dbPass}", $envContent);
        file_put_contents($envPath, $envContent);
    }
}