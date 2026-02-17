<?php

namespace Tests;

use PHPUnit\Framework\TestCase as BaseTestCase;
use App\Logger\AppLogger;
use App\Database\DatabaseConfig;
use App\Database\MySqlConnection;
use App\Repository\RepositoryFactory;

/**
 * Базовый класс для всех тестов
 */
abstract class TestCase extends BaseTestCase
{
    /**
     * @var AppLogger|\PHPUnit\Framework\MockObject\MockObject
     */
    protected $logger;

    /**
     * @var MySqlConnection|\PHPUnit\Framework\MockObject\MockObject
     */
    protected $dbConnection;

    /**
     * Установка перед каждым тестом
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Создаем мок для логгера
        $this->logger = $this->createMock(AppLogger::class);

        // Создаем мок для соединения с БД
        $this->dbConnection = $this->createMock(MySqlConnection::class);

        // Сбрасываем фабрику репозиториев
        RepositoryFactory::resetConnection();
    }

    /**
     * Очистка после каждого теста
     */
    protected function tearDown(): void
    {
        RepositoryFactory::resetConnection();
        parent::tearDown();
    }

    /**
     * Создание PDOStatement мока
     *
     * @param mixed $returnValue
     * @return \PDOStatement|\PHPUnit\Framework\MockObject\MockObject
     */
    protected function createPdoStatementMock($returnValue = null)
    {
        $stmt = $this->createMock(\PDOStatement::class);

        if ($returnValue !== null) {
            if (is_array($returnValue)) {
                $stmt->method('fetchAll')->willReturn($returnValue);
                $stmt->method('fetch')->willReturn($returnValue[0] ?? null);
            } else {
                $stmt->method('fetchColumn')->willReturn($returnValue);
            }
        }

        $stmt->method('execute')->willReturn(true);

        return $stmt;
    }

    /**
     * Создание PDO мока
     *
     * @return \PDO|\PHPUnit\Framework\MockObject\MockObject
     */
    protected function createPdoMock()
    {
        $pdo = $this->createMock(\PDO::class);
        $pdo->method('prepare')->willReturn($this->createPdoStatementMock());
        $pdo->method('query')->willReturn($this->createPdoStatementMock());
        $pdo->method('exec')->willReturn(1);

        return $pdo;
    }
}