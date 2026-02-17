<?php

namespace App\Database;

/**
 * Конфигурация базы данных
 *
 * @package App\Database
 */
class DatabaseConfig
{
    /**
     * @var string Драйвер БД
     */
    private string $driver;

    /**
     * @var string Хост
     */
    private string $host;

    /**
     * @var int Порт
     */
    private int $port;

    /**
     * @var string Название БД
     */
    private string $database;

    /**
     * @var string Имя пользователя
     */
    private string $username;

    /**
     * @var string Пароль
     */
    private string $password;

    /**
     * @var string Кодировка
     */
    private string $charset;

    /**
     * Конструктор конфигурации
     *
     * @param array $config
     */
    public function __construct(array $config = [])
    {
        // Читаем из переменных окружения
        $this->driver = $config['driver'] ?? getenv('DB_CONNECTION') ?: 'mysql';
        $this->host = $config['host'] ?? getenv('DB_HOST') ?: 'train-db';
        $this->port = (int)($config['port'] ?? getenv('DB_PORT') ?: 3306);
        $this->database = $config['database'] ?? getenv('DB_DATABASE') ?: 'train_db';
        $this->username = $config['username'] ?? getenv('DB_USERNAME') ?: 'root';
        $this->password = $config['password'] ?? getenv('DB_PASSWORD') ?: 'rootpassword';
        $this->charset = $config['charset'] ?? 'utf8mb4';

        // Логируем конфигурацию для отладки
        error_log(sprintf(
            "DatabaseConfig: host=%s, db=%s, user=%s",
            $this->host,
            $this->database,
            $this->username
        ));
    }

    /**
     * Получить DSN строку
     *
     * @return string
     */
    public function getDsn(): string
    {
        return sprintf(
            '%s:host=%s;port=%d;charset=%s',
            $this->driver,
            $this->host,
            $this->port,
            $this->charset
        );
    }

    /**
     * Получить DSN с базой данных
     *
     * @return string
     */
    public function getDsnWithDatabase(): string
    {
        return sprintf(
            '%s:host=%s;port=%d;dbname=%s;charset=%s',
            $this->driver,
            $this->host,
            $this->port,
            $this->database,
            $this->charset
        );
    }

    /**
     * Получить название БД
     *
     * @return string
     */
    public function getDatabase(): string
    {
        return $this->database;
    }

    /**
     * Получить имя пользователя
     *
     * @return string
     */
    public function getUsername(): string
    {
        return $this->username;
    }

    /**
     * Получить пароль
     *
     * @return string
     */
    public function getPassword(): string
    {
        return $this->password;
    }

    /**
     * Получить опции PDO
     *
     * @return array
     */
    public function getPdoOptions(): array
    {
        return [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
            \PDO::ATTR_EMULATE_PREPARES => false,
            \PDO::ATTR_TIMEOUT => 5,
            \PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$this->charset}"
        ];
    }
}