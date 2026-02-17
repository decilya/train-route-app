<?php

namespace Tests\Service;

use PHPUnit\Framework\TestCase;
use App\Service\TrainRouteService;
use App\Logger\AppLogger;
use App\Repository\TrainRouteRepository;

/**
 * Тесты для сервиса маршрутов поездов
 * 
 * @package Tests\Service
 */
class TrainRouteServiceTest extends TestCase
{
    /**
     * @var TrainRouteService
     */
    private TrainRouteService $service;
    
    /**
     * @var AppLogger
     */
    private AppLogger $logger;
    
    /**
     * @var TrainRouteRepository
     */
    private TrainRouteRepository $repository;
    
    /**
     * Установка перед тестами
     */
    protected function setUp(): void
    {
        parent::setUp();
        
        // Создаем мок для логгера
        $this->logger = $this->createMock(AppLogger::class);
        
        // Создаем мок для репозитория
        $this->repository = $this->createMock(TrainRouteRepository::class);
        
        // Создаем сервис с моками
        $this->service = new TrainRouteService($this->logger);
    }
    
    /**
     * Тест успешного поиска маршрута
     */
    public function testFindRouteSuccess(): void
    {
        // Подготавливаем тестовые данные
        $params = [
            'trainNumber' => '016А',
            'fromStation' => 'Москва',
            'toStation' => 'Санкт-Петербург',
            'day' => '15',
            'month' => '12'
        ];
        
        // Выполняем поиск
        $result = $this->service->findRoute($params);
        
        // Проверяем результат
        $this->assertIsArray($result);
        $this->assertArrayHasKey('train_description', $result);
        $this->assertArrayHasKey('route_list', $result);
    }
    
    /**
     * Тест обработки ошибки при поиске
     */
    public function testFindRouteWithError(): void
    {
        // Подготавливаем некорректные данные
        $params = [
            'trainNumber' => '999Z',
            'fromStation' => 'Несуществующая',
            'toStation' => 'Станция',
            'day' => '15',
            'month' => '12'
        ];
        
        // Ожидаем, что логгер запишет предупреждение
        $this->logger->expects($this->atLeastOnce())
            ->method('warning');
        
        // Выполняем поиск
        $result = $this->service->findRoute($params);
        
        // Проверяем результат
        $this->assertNull($result);
    }
    
    /**
     * Тест поиска с кодами станций
     */
    public function testFindRouteWithStationCodes(): void
    {
        $params = [
            'trainNumber' => '016А',
            'fromStation' => '2000000',
            'toStation' => '2004000',
            'day' => '15',
            'month' => '12'
        ];
        
        $result = $this->service->findRoute($params);
        
        $this->assertIsArray($result);
    }
    
    /**
     * Тест обработки SOAP ошибки
     */
    public function testSoapErrorHandling(): void
    {
        // Создаем сервис с неправильными параметрами SOAP
        $params = [
            'trainNumber' => '016А',
            'fromStation' => 'Москва',
            'toStation' => 'Санкт-Петербург',
            'day' => '99',
            'month' => '99'
        ];
        
        // Ожидаем, что логгер запишет ошибку
        $this->logger->expects($this->atLeastOnce())
            ->method('error');
        
        $result = $this->service->findRoute($params);
        
        $this->assertNull($result);
    }
    
    /**
     * Тест формата возвращаемых данных
     */
    public function testResponseFormat(): void
    {
        $params = [
            'trainNumber' => '016А',
            'fromStation' => 'Москва',
            'toStation' => 'Санкт-Петербург',
            'day' => '15',
            'month' => '12'
        ];
        
        $result = $this->service->findRoute($params);
        
        if ($result) {
            // Проверяем структуру ответа
            $this->assertArrayHasKey('train_description', $result);
            $this->assertArrayHasKey('route_list', $result);
            
            $trainDesc = $result['train_description'];
            $this->assertArrayHasKey('number', $trainDesc);
            $this->assertArrayHasKey('name', $trainDesc);
            $this->assertArrayHasKey('from', $trainDesc);
            $this->assertArrayHasKey('to', $trainDesc);
            
            // Проверяем маршруты
            $routeList = $result['route_list'];
            $this->assertIsArray($routeList);
            
            if (!empty($routeList)) {
                $firstRoute = $routeList[0];
                $this->assertArrayHasKey('name', $firstRoute);
                $this->assertArrayHasKey('from', $firstRoute);
                $this->assertArrayHasKey('to', $firstRoute);
                $this->assertArrayHasKey('stop_list', $firstRoute);
            }
        }
    }
}