<?php

namespace App\Database;

use PDO;
use PDOException;
use RuntimeException;

/**
 * MySQL подключение к базе данных
 *
 * @package App\Database
 */
class MySqlConnection implements ConnectionInterface
{
    /**
     * @var PDO|null Соединение с БД
     */
    private ?PDO $connection = null;

    /**
     * @var DatabaseConfig Конфигурация
     */
    private DatabaseConfig $config;

    /**
     * @var int Максимальное количество попыток подключения
     */
    private int $maxRetries = 5;

    /**
     * @var int Задержка между попытками в секундах
     */
    private int $retryDelay = 3;

    /**
     * Конструктор подключения
     *
     * @param DatabaseConfig $config
     */
    public function __construct(DatabaseConfig $config)
    {
        $this->config = $config;
    }

    /**
     * {@inheritdoc}
     */
    public function getConnection(): PDO
    {
        if ($this->connection === null) {
            $this->connectWithRetry();
        }

        return $this->connection;
    }

    /**
     * {@inheritdoc}
     */
    public function isConnected(): bool
    {
        return $this->connection !== null;
    }

    /**
     * {@inheritdoc}
     */
    public function disconnect(): void
    {
        $this->connection = null;
    }

    /**
     * Подключение с повторными попытками
     *
     * @return void
     * @throws RuntimeException
     */
    private function connectWithRetry(): void
    {
        $attempt = 1;
        $lastException = null;

        while ($attempt <= $this->maxRetries) {
            try {
                $this->connect();
                return;
            } catch (PDOException $e) {
                $lastException = $e;

                if ($attempt < $this->maxRetries) {
                    error_log("Попытка подключения к БД {$attempt} из {$this->maxRetries} не удалась. Повтор через {$this->retryDelay} сек...");
                    sleep($this->retryDelay);
                }

                $attempt++;
            }
        }

        throw new RuntimeException(
            'Не удалось подключиться к БД после ' . $this->maxRetries . ' попыток. Последняя ошибка: ' . $lastException->getMessage()
        );
    }

    /**
     * Установка соединения с БД
     *
     * @return void
     * @throws PDOException
     */
    private function connect(): void
    {
        try {
            $this->connection = new PDO(
                $this->config->getDsn(),
                $this->config->getUsername(),
                $this->config->getPassword(),
                $this->config->getPdoOptions()
            );

            $this->createDatabaseIfNotExists();

            $this->connection->exec("USE `{$this->config->getDatabase()}`");

        } catch (PDOException $e) {
            $this->connection = null;
            throw $e;
        }
    }

    /**
     * Создание базы данных если не существует
     *
     * @return void
     */
    private function createDatabaseIfNotExists(): void
    {
        $database = $this->config->getDatabase();
        $this->connection->exec("CREATE DATABASE IF NOT EXISTS `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }
}