<?php

namespace App\Repository;

use App\Database\ConnectionInterface;
use App\Database\MySqlConnection;
use App\Database\DatabaseConfig;
use RuntimeException;

/**
 * Фабрика для создания репозиториев
 *
 * @package App\Repository
 */
class RepositoryFactory
{
    /**
     * @var ConnectionInterface|null
     */
    private static ?ConnectionInterface $connection = null;

    /**
     * Получить соединение с БД (Singleton)
     *
     * @return ConnectionInterface
     */
    private static function getConnection(): ConnectionInterface
    {
        if (self::$connection === null) {
            $config = new DatabaseConfig();
            self::$connection = new MySqlConnection($config);
        }

        return self::$connection;
    }

    /**
     * Создать репозиторий маршрутов
     *
     * @return TrainRouteRepository
     */
    public static function createTrainRouteRepository(): TrainRouteRepository
    {
        return new TrainRouteRepository(self::getConnection());
    }

    /**
     * Сбросить соединение (для тестов)
     *
     * @return void
     */
    public static function resetConnection(): void
    {
        if (self::$connection !== null) {
            self::$connection->disconnect();
            self::$connection = null;
        }
    }

    /**
     * Установить соединение (для тестов)
     *
     * @param ConnectionInterface $connection
     * @return void
     */
    public static function setConnection(ConnectionInterface $connection): void
    {
        self::$connection = $connection;
    }
}