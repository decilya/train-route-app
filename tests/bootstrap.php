<?php
require_once __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;

date_default_timezone_set('Europe/Moscow');

// Загрузка переменных окружения для тестов, если файл существует
$envFile = __DIR__ . '/../.env.testing';
if (file_exists($envFile)) {
    try {
        $dotenv = Dotenv::createImmutable(__DIR__ . '/../', '.env.testing');
        $dotenv->load();
    } catch (Exception $e) {
        echo "Предупреждение: Не удалось загрузить .env.testing: " . $e->getMessage() . "\n";
    }
} else {
    echo "Предупреждение: Файл .env.testing не найден, используются значения по умолчанию\n";
}

// Установка переменных окружения по умолчанию для тестов
if (!getenv('APP_ENV')) {
    putenv('APP_ENV=testing');
}
if (!getenv('DB_CONNECTION')) {
    putenv('DB_CONNECTION=sqlite');
}
if (!getenv('DB_DATABASE')) {
    putenv('DB_DATABASE=:memory:');
}