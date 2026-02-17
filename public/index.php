<?php

/**
 * Главный входной файл приложения
 *
 * @package App
 */

require_once __DIR__ . '/../vendor/autoload.php';

use App\Controller\TrainController;
use App\Logger\AppLogger;
use App\Config\SoapConfig;

// Загрузка переменных окружения
$env = parse_ini_file(__DIR__ . '/../.env');

// Настройка обработки ошибок
error_reporting(E_ALL);
ini_set('display_errors', $env['APP_DEBUG'] ?? '0');

// Создание логгера
$logger = new AppLogger();

// Создание конфигурации SOAP
$soapConfig = new SoapConfig();

// Маршрутизация
$requestUri = $_SERVER['REQUEST_URI'];
$requestMethod = $_SERVER['REQUEST_METHOD'];

// Простая маршрутизация
if ($requestUri === '/' && $requestMethod === 'GET') {
    // Отображение главной страницы
    require_once __DIR__ . '/../src/View/layout.php';
} elseif ($requestUri === '/api/train/route' && $requestMethod === 'POST') {
    // Обработка AJAX запроса
    $controller = new TrainController($logger, $soapConfig);
    $controller->getRoute();
} else {
    // 404 Not Found
    http_response_code(404);
    echo json_encode(['error' => 'Страница не найдена']);
}