<?php

namespace App\Logger;

use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Formatter\LineFormatter;

/**
 * Логгер приложения
 * 
 * @package App\Logger
 */
class AppLogger
{
    /**
     * @var Logger Экземпляр Monolog
     */
    private Logger $logger;
    
    /**
     * @var string Путь к директории с логами
     */
    private string $logPath;
    
    /**
     * Конструктор логгера
     */
    public function __construct()
    {
        $this->logPath = __DIR__ . '/../../logs';
        $this->initializeLogger();
    }
    
    /**
     * Инициализация логгера
     * 
     * @return void
     */
    private function initializeLogger(): void
    {
        // Создаем директорию для логов, если её нет
        if (!is_dir($this->logPath)) {
            mkdir($this->logPath, 0777, true);
        }
        
        $this->logger = new Logger('train_app');
        
        $dateFormat = "Y-m-d H:i:s";
        $output = "[%datetime%] %channel%.%level_name%: %message% %context% %extra%\n";
        $formatter = new LineFormatter($output, $dateFormat);
        
        $infoHandler = new RotatingFileHandler($this->logPath . '/app.log', 30, Logger::INFO);
        $infoHandler->setFormatter($formatter);
        $this->logger->pushHandler($infoHandler);
        
        $errorHandler = new RotatingFileHandler($this->logPath . '/error.log', 30, Logger::ERROR);
        $errorHandler->setFormatter($formatter);
        $this->logger->pushHandler($errorHandler);
        
        // В режиме разработки выводим логи в консоль
        if (getenv('APP_ENV') === 'dev') {
            $stdoutHandler = new StreamHandler('php://stdout', Logger::DEBUG);
            $stdoutHandler->setFormatter($formatter);
            $this->logger->pushHandler($stdoutHandler);
        }
    }
    
    /**
     * Логирование информационного сообщения
     * 
     * @param string $message Сообщение
     * @param array $context Контекст
     * @return void
     */
    public function info(string $message, array $context = []): void
    {
        $this->logger->info($this->formatMessage($message), $this->formatContext($context));
    }
    
    /**
     * Логирование предупреждения
     * 
     * @param string $message Сообщение
     * @param array $context Контекст
     * @return void
     */
    public function warning(string $message, array $context = []): void
    {
        $this->logger->warning($this->formatMessage($message), $this->formatContext($context));
    }
    
    /**
     * Логирование ошибки
     * 
     * @param string $message Сообщение
     * @param array $context Контекст
     * @return void
     */
    public function error(string $message, array $context = []): void
    {
        $this->logger->error($this->formatMessage($message), $this->formatContext($context));
    }
    
    /**
     * Логирование отладочной информации
     * 
     * @param string $message Сообщение
     * @param array $context Контекст
     * @return void
     */
    public function debug(string $message, array $context = []): void
    {
        $this->logger->debug($this->formatMessage($message), $this->formatContext($context));
    }
    
    /**
     * Форматирование сообщения
     * 
     * @param string $message
     * @return string
     */
    private function formatMessage(string $message): string
    {
        // Добавляем IP пользователя, если есть
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'CLI';
        return "[$ip] $message";
    }
    
    /**
     * Форматирование контекста
     * 
     * @param array $context
     * @return array
     */
    private function formatContext(array $context): array
    {
        $context['request_uri'] = $_SERVER['REQUEST_URI'] ?? 'CLI';
        $context['request_method'] = $_SERVER['REQUEST_METHOD'] ?? 'CLI';
        
        // Маскируем пасс
        if (isset($context['password'])) {
            $context['password'] = '***';
        }
        
        if (isset($context['auth']['psw'])) {
            $context['auth']['psw'] = '***';
        }
        
        return $context;
    }
    
    /**
     * Логирование SOAP запроса
     * 
     * @param string $method Метод SOAP
     * @param array $request Запрос
     * @return void
     */
    public function logSoapRequest(string $method, array $request): void
    {
        $this->info("SOAP Request: $method", [
            'soap_method' => $method,
            'request' => $this->maskSensitiveData($request)
        ]);
    }
    
    /**
     * Логирование SOAP ответа
     * 
     * @param string $method Метод SOAP
     * @param mixed $response Ответ
     * @return void
     */
    public function logSoapResponse(string $method, $response): void
    {
        $this->info("SOAP Response: $method", [
            'soap_method' => $method,
            'response' => json_encode($response)
        ]);
    }
    
    /**
     * Логирование SOAP ошибки
     * 
     * @param string $method Метод SOAP
     * @param string $error Ошибка
     * @return void
     */
    public function logSoapError(string $method, string $error): void
    {
        $this->error("SOAP Error: $method", [
            'soap_method' => $method,
            'error' => $error
        ]);
    }
    
    /**
     * Маскирование пасс и т.п.
     * 
     * @param array $data Данные
     * @return array
     */
    private function maskSensitiveData(array $data): array
    {
        $sensitiveFields = ['password', 'psw', 'token', 'access_token'];
        
        foreach ($data as $key => &$value) {
            if (in_array($key, $sensitiveFields)) {
                $value = '***';
            } elseif (is_array($value)) {
                $value = $this->maskSensitiveData($value);
            }
        }
        
        return $data;
    }
    
    /**
     * Очистка старых логов
     * 
     * @param int $days Количество дней для хранения
     * @return void
     */
    public function cleanOldLogs(int $days = 30): void
    {
        $files = glob($this->logPath . '/*.log');
        $now = time();
        
        foreach ($files as $file) {
            if (is_file($file)) {
                if ($now - filemtime($file) >= $days * 24 * 60 * 60) {
                    unlink($file);
                    $this->info("Удален старый лог-файл: " . basename($file));
                }
            }
        }
    }
}