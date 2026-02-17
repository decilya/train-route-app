<?php

namespace App\Repository;

use App\Database\ConnectionInterface;
use PDO;

/**
 * Абстрактный репозиторий
 *
 * @package App\Repository
 */
abstract class AbstractRepository
{
    /**
     * @var ConnectionInterface Подключение к БД
     */
    protected ConnectionInterface $connection;

    /**
     * @var string Название таблицы
     */
    protected string $table;

    /**
     * Конструктор абстрактного репозитория
     *
     * @param ConnectionInterface $connection
     * @param string $table
     */
    public function __construct(ConnectionInterface $connection, string $table)
    {
        $this->connection = $connection;
        $this->table = $table;
    }

    /**
     * Получить PDO соединение
     *
     * @return PDO
     */
    protected function getPdo(): PDO
    {
        return $this->connection->getConnection();
    }

    /**
     * Найти запись по ID
     *
     * @param int $id
     * @return array|null
     */
    public function find(int $id): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE id = :id";
        $stmt = $this->getPdo()->prepare($sql);
        $stmt->execute(['id' => $id]);

        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Получить все записи
     *
     * @return array
     */
    public function findAll(): array
    {
        $sql = "SELECT * FROM {$this->table} ORDER BY created_at DESC";
        $stmt = $this->getPdo()->query($sql);

        return $stmt->fetchAll();
    }

    /**
     * Удалить запись по ID
     *
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE id = :id";
        $stmt = $this->getPdo()->prepare($sql);

        return $stmt->execute(['id' => $id]);
    }
}