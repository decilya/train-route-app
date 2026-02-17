<?php

namespace App\Repository;

use App\Model\TrainRoute;
use App\Database\ConnectionInterface;
use RuntimeException;

/**
 * Репозиторий для работы с маршрутами поездов
 * Соблюдает принципы SOLID:
 * - Single Responsibility: только работа с маршрутами
 * - Open/Closed: можно расширять через наследование
 * - Liskov Substitution: можно заменить на другой репозиторий
 * - Interface Segregation: использует только нужные методы
 * - Dependency Inversion: зависит от абстракции ConnectionInterface
 * 
 * @package App\Repository
 */
class TrainRouteRepository extends AbstractRepository
{
    /**
     * Конструктор репозитория
     * 
     * @param ConnectionInterface $connection
     */
    public function __construct(ConnectionInterface $connection)
    {
        parent::__construct($connection, 'train_routes');
        $this->createTableIfNotExists();
    }
    
    /**
     * Создание таблицы если её нет
     * 
     * @return void
     * @throws RuntimeException
     */
    private function createTableIfNotExists(): void
    {
        $sql = "
            CREATE TABLE IF NOT EXISTS {$this->table} (
                id INT AUTO_INCREMENT PRIMARY KEY,
                train_number VARCHAR(10) NOT NULL,
                from_station VARCHAR(50) NOT NULL,
                to_station VARCHAR(50) NOT NULL,
                departure_day INT NOT NULL,
                departure_month INT NOT NULL,
                route_data JSON NOT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NULL,
                INDEX idx_train_number (train_number),
                INDEX idx_stations (from_station, to_station),
                INDEX idx_date (departure_day, departure_month)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";
        
        try {
            $this->getPdo()->exec($sql);
        } catch (\PDOException $e) {
            throw new RuntimeException('Ошибка создания таблицы: ' . $e->getMessage());
        }
    }
    
    /**
     * Сохранение маршрута
     * 
     * @param TrainRoute $route
     * @return bool
     */
    public function save(TrainRoute $route): bool
    {
        $sql = "
            INSERT INTO {$this->table} (
                train_number, from_station, to_station, 
                departure_day, departure_month, route_data, 
                created_at
            ) VALUES (
                :train_number, :from_station, :to_station,
                :departure_day, :departure_month, :route_data,
                :created_at
            )
        ";
        
        try {
            $stmt = $this->getPdo()->prepare($sql);
            
            return $stmt->execute([
                'train_number' => $route->getTrainNumber(),
                'from_station' => $route->getFromStation(),
                'to_station' => $route->getToStation(),
                'departure_day' => $route->getDepartureDay(),
                'departure_month' => $route->getDepartureMonth(),
                'route_data' => $route->getRouteData(),
                'created_at' => $route->getCreatedAt()->format('Y-m-d H:i:s')
            ]);
            
        } catch (\PDOException $e) {
            throw new RuntimeException('Ошибка сохранения маршрута: ' . $e->getMessage());
        }
    }
    
    /**
     * Поиск маршрута по параметрам
     * 
     * @param string $trainNumber
     * @param string $fromStation
     * @param string $toStation
     * @param int $day
     * @param int $month
     * @return TrainRoute|null
     */
    public function findByParams(
        string $trainNumber,
        string $fromStation,
        string $toStation,
        int $day,
        int $month
    ): ?TrainRoute {
        $sql = "
            SELECT * FROM {$this->table} 
            WHERE train_number = :train_number 
                AND from_station = :from_station 
                AND to_station = :to_station 
                AND departure_day = :departure_day 
                AND departure_month = :departure_month
            ORDER BY created_at DESC 
            LIMIT 1
        ";
        
        try {
            $stmt = $this->getPdo()->prepare($sql);
            $stmt->execute([
                'train_number' => $trainNumber,
                'from_station' => $fromStation,
                'to_station' => $toStation,
                'departure_day' => $day,
                'departure_month' => $month
            ]);
            
            $data = $stmt->fetch();
            
            if ($data) {
                return $this->hydrate($data);
            }
            
            return null;
            
        } catch (\PDOException $e) {
            throw new RuntimeException('Ошибка поиска маршрута: ' . $e->getMessage());
        }
    }
    
    /**
     * Поиск маршрутов по номеру поезда
     * 
     * @param string $trainNumber
     * @return TrainRoute[]
     */
    public function findByTrainNumber(string $trainNumber): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE train_number = :train_number ORDER BY created_at DESC";
        
        try {
            $stmt = $this->getPdo()->prepare($sql);
            $stmt->execute(['train_number' => $trainNumber]);
            
            $results = [];
            while ($row = $stmt->fetch()) {
                $results[] = $this->hydrate($row);
            }
            
            return $results;
            
        } catch (\PDOException $e) {
            throw new RuntimeException('Ошибка поиска маршрутов: ' . $e->getMessage());
        }
    }
    
    /**
     * Обновление существующего маршрута
     * 
     * @param TrainRoute $route
     * @return bool
     */
    public function update(TrainRoute $route): bool
    {
        if (!$route->getId()) {
            throw new RuntimeException('Невозможно обновить маршрут без ID');
        }
        
        $sql = "
            UPDATE {$this->table} 
            SET train_number = :train_number,
                from_station = :from_station,
                to_station = :to_station,
                departure_day = :departure_day,
                departure_month = :departure_month,
                route_data = :route_data,
                updated_at = :updated_at
            WHERE id = :id
        ";
        
        try {
            $stmt = $this->getPdo()->prepare($sql);
            
            return $stmt->execute([
                'id' => $route->getId(),
                'train_number' => $route->getTrainNumber(),
                'from_station' => $route->getFromStation(),
                'to_station' => $route->getToStation(),
                'departure_day' => $route->getDepartureDay(),
                'departure_month' => $route->getDepartureMonth(),
                'route_data' => $route->getRouteData(),
                'updated_at' => (new \DateTime())->format('Y-m-d H:i:s')
            ]);
            
        } catch (\PDOException $e) {
            throw new RuntimeException('Ошибка обновления маршрута: ' . $e->getMessage());
        }
    }
    
    /**
     * Гидратация модели из данных БД
     * 
     * @param array $data
     * @return TrainRoute
     */
    private function hydrate(array $data): TrainRoute
    {
        $route = new TrainRoute();
        $route->setId((int)$data['id'])
            ->setTrainNumber($data['train_number'])
            ->setFromStation($data['from_station'])
            ->setToStation($data['to_station'])
            ->setDepartureDay((int)$data['departure_day'])
            ->setDepartureMonth((int)$data['departure_month'])
            ->setRouteData($data['route_data'])
            ->setCreatedAt(new \DateTime($data['created_at']));
        
        if ($data['updated_at']) {
            $route->setUpdatedAt(new \DateTime($data['updated_at']));
        }
        
        return $route;
    }
    
    /**
     * Проверка существования маршрута
     * 
     * @param string $trainNumber
     * @param string $fromStation
     * @param string $toStation
     * @param int $day
     * @param int $month
     * @return bool
     */
    public function exists(
        string $trainNumber,
        string $fromStation,
        string $toStation,
        int $day,
        int $month
    ): bool {
        $sql = "
            SELECT COUNT(*) FROM {$this->table} 
            WHERE train_number = :train_number 
                AND from_station = :from_station 
                AND to_station = :to_station 
                AND departure_day = :departure_day 
                AND departure_month = :departure_month
        ";
        
        try {
            $stmt = $this->getPdo()->prepare($sql);
            $stmt->execute([
                'train_number' => $trainNumber,
                'from_station' => $fromStation,
                'to_station' => $toStation,
                'departure_day' => $day,
                'departure_month' => $month
            ]);
            
            return (int)$stmt->fetchColumn() > 0;
            
        } catch (\PDOException $e) {
            throw new RuntimeException('Ошибка проверки существования маршрута: ' . $e->getMessage());
        }
    }
    
    /**
     * Получить количество записей
     * 
     * @return int
     */
    public function count(): int
    {
        $sql = "SELECT COUNT(*) FROM {$this->table}";
        
        try {
            return (int)$this->getPdo()->query($sql)->fetchColumn();
        } catch (\PDOException $e) {
            throw new RuntimeException('Ошибка подсчета записей: ' . $e->getMessage());
        }
    }
    
    /**
     * Очистка таблицы (для тестов)
     * 
     * @return void
     */
    public function truncate(): void
    {
        try {
            $this->getPdo()->exec("TRUNCATE TABLE {$this->table}");
        } catch (\PDOException $e) {
            throw new RuntimeException('Ошибка очистки таблицы: ' . $e->getMessage());
        }
    }
}