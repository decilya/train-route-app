<?php

namespace App\Database;

/**
 * Интерфейс для подключения к базе данных
 *
 * @package App\Database
 */
interface ConnectionInterface
{
    /**
     * Получить соединение с БД
     *
     * @return \PDO
     */
    public function getConnection(): \PDO;

    /**
     * Проверить соединение
     *
     * @return bool
     */
    public function isConnected(): bool;

    /**
     * Закрыть соединение
     *
     * @return void
     */
    public function disconnect(): void;
}