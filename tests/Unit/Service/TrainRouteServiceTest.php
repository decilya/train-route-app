<?php

namespace Tests\Unit\Service;

use Tests\TestCase;
use App\Service\TrainRouteService;
use App\Service\TrainSoapClient;
use App\Repository\TrainRouteRepository;
use App\Config\SoapConfig;
use App\Model\TrainRoute;

/**
 * Тесты для сервиса маршрутов поездов
 *
 * @coversDefaultClass \App\Service\TrainRouteService
 */
class TrainRouteServiceTest extends TestCase
{
    /**
     * @var TrainRouteService
     */
    private $service;

    /**
     * @var TrainSoapClient|\PHPUnit\Framework\MockObject\MockObject
     */
    private $soapClient;

    /**
     * @var TrainRouteRepository|\PHPUnit\Framework\MockObject\MockObject
     */
    private $repository;

    /**
     * @var SoapConfig|\PHPUnit\Framework\MockObject\MockObject
     */
    private $soapConfig;

    /**
     * Установка перед каждым тестом
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Создаем моки
        $this->soapConfig = $this->createMock(SoapConfig::class);
        $this->soapClient = $this->createMock(TrainSoapClient::class);
        $this->repository = $this->createMock(TrainRouteRepository::class);

        // Создаем экземпляр сервиса без вызова конструктора
        $reflection = new \ReflectionClass(TrainRouteService::class);
        $this->service = $reflection->newInstanceWithoutConstructor();

        // Устанавливаем зависимости через рефлексию
        $soapClientProperty = $reflection->getProperty('soapClient');
        $soapClientProperty->setAccessible(true);
        $soapClientProperty->setValue($this->service, $this->soapClient);

        $repositoryProperty = $reflection->getProperty('repository');
        $repositoryProperty->setAccessible(true);
        $repositoryProperty->setValue($this->service, $this->repository);

        $loggerProperty = $reflection->getProperty('logger');
        $loggerProperty->setAccessible(true);
        $loggerProperty->setValue($this->service, $this->logger);

        $soapConfigProperty = $reflection->getProperty('soapConfig');
        $soapConfigProperty->setAccessible(true);
        $soapConfigProperty->setValue($this->service, $this->soapConfig);
    }

    /**
     * Тест успешного поиска маршрута с кодами станций
     *
     * @covers ::findRoute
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

        $soapResponse = (object)[
            'train_description' => (object)[
                'number' => '016А',
                'name' => '',
                'from' => 'МОСКВА',
                'to' => 'САНКТ-ПЕТЕРБУРГ'
            ],
            'route_list' => (object)[
                'name' => 'ОСНОВНОЙ МАРШРУТ',
                'from' => 'МОСКВА',
                'to' => 'САНКТ-ПЕТЕРБУРГ',
                'stop_list' => [
                    (object)[
                        'stop' => 'МОСКВА',
                        'arrival_time' => '',
                        'departure_time' => '00:43',
                        'stop_time' => 0
                    ]
                ]
            ]
        ];

        $this->soapClient->expects($this->once())
            ->method('getTrainRoute')
            ->with($params)
            ->willReturn($soapResponse);

        $this->repository->expects($this->once())
            ->method('save')
            ->with($this->isInstanceOf(TrainRoute::class))
            ->willReturn(true);

        $result = $this->service->findRoute($params);

        $this->assertNotNull($result);
        $this->assertArrayHasKey('train_description', $result);
        $this->assertArrayHasKey('route_list', $result);
        $this->assertEquals('016А', $result['train_description']['number']);
    }

    /**
     * Тест успешного поиска маршрута с названиями станций
     *
     * @covers ::findRoute
     * @covers ::findStationCode
     */
    public function testFindRouteWithStationNames(): void
    {
        $params = [
            'trainNumber' => '016А',
            'fromStation' => 'Москва',
            'toStation' => 'Санкт-Петербург',
            'day' => '15',
            'month' => '12'
        ];

        // Мокаем поиск станций
        $stationResponse = (object)[
            'return' => (object)[
                'item' => (object)[
                    'code' => '2000000'
                ]
            ]
        ];

        $this->soapClient->expects($this->exactly(2))
            ->method('findStation')
            ->willReturn($stationResponse);

        $soapResponse = (object)[
            'train_description' => (object)[
                'number' => '016А',
                'name' => '',
                'from' => 'МОСКВА',
                'to' => 'САНКТ-ПЕТЕРБУРГ'
            ],
            'route_list' => (object)[
                'name' => 'ОСНОВНОЙ МАРШРУТ',
                'from' => 'МОСКВА',
                'to' => 'САНКТ-ПЕТЕРБУРГ',
                'stop_list' => [
                    (object)[
                        'stop' => 'МОСКВА',
                        'arrival_time' => '',
                        'departure_time' => '00:43',
                        'stop_time' => 0
                    ]
                ]
            ]
        ];

        $this->soapClient->expects($this->once())
            ->method('getTrainRoute')
            ->willReturn($soapResponse);

        $this->repository->expects($this->once())
            ->method('save')
            ->with($this->isInstanceOf(TrainRoute::class))
            ->willReturn(true);

        $result = $this->service->findRoute($params);

        $this->assertNotNull($result);
    }

    /**
     * Тест, когда станция отправления не найдена
     *
     * @covers ::findRoute
     * @covers ::findStationCode
     */
    public function testFromStationNotFound(): void
    {
        $params = [
            'trainNumber' => '016А',
            'fromStation' => 'Несуществующая',
            'toStation' => 'Санкт-Петербург',
            'day' => '15',
            'month' => '12'
        ];

        $this->soapClient->expects($this->once())
            ->method('findStation')
            ->with('Несуществующая')
            ->willReturn(null);

        $this->soapClient->expects($this->never())
            ->method('getTrainRoute');

        $this->logger->expects($this->once())
            ->method('warning')
            ->with($this->stringContains('Станция отправления не найдена'));

        $result = $this->service->findRoute($params);

        $this->assertNull($result);
    }

    /**
     * Тест, когда станция назначения не найдена
     *
     * @covers ::findRoute
     * @covers ::findStationCode
     */
    public function testToStationNotFound(): void
    {
        $params = [
            'trainNumber' => '016А',
            'fromStation' => 'Москва',
            'toStation' => 'Несуществующая',
            'day' => '15',
            'month' => '12'
        ];

        $stationResponse = (object)[
            'return' => (object)[
                'item' => (object)[
                    'code' => '2000000'
                ]
            ]
        ];

        $this->soapClient->expects($this->exactly(2))
            ->method('findStation')
            ->willReturnOnConsecutiveCalls($stationResponse, null);

        $this->soapClient->expects($this->never())
            ->method('getTrainRoute');

        $this->logger->expects($this->once())
            ->method('warning')
            ->with($this->stringContains('Станция назначения не найдена'));

        $result = $this->service->findRoute($params);

        $this->assertNull($result);
    }

    /**
     * Тест обработки SOAP ошибки
     *
     * @covers ::findRoute
     */
    public function testSoapError(): void
    {
        $params = [
            'trainNumber' => '016А',
            'fromStation' => '2000000',
            'toStation' => '2004000',
            'day' => '15',
            'month' => '12'
        ];

        $this->soapClient->expects($this->once())
            ->method('getTrainRoute')
            ->willThrowException(new \SoapFault('Server', 'SOAP Error'));

        $this->logger->expects($this->once())
            ->method('error')
            ->with($this->stringContains('Ошибка SOAP'));

        $result = $this->service->findRoute($params);

        $this->assertNull($result);
    }

    /**
     * Тест парсинга ответа с массивом остановок
     *
     * @covers ::parseSoapResponse
     * @covers ::parseRoute
     * @covers ::parseStop
     */
    public function testParseSoapResponseWithArrayStops(): void
    {
        $params = [
            'trainNumber' => '016А',
            'fromStation' => '2000000',
            'toStation' => '2004000',
            'day' => '15',
            'month' => '12'
        ];

        $soapResponse = (object)[
            'train_description' => (object)[
                'number' => '016А',
                'name' => 'НЕВА',
                'from' => 'МОСКВА',
                'to' => 'САНКТ-ПЕТЕРБУРГ'
            ],
            'route_list' => (object)[
                'name' => 'ОСНОВНОЙ МАРШРУТ',
                'from' => 'МОСКВА',
                'to' => 'САНКТ-ПЕТЕРБУРГ',
                'stop_list' => [
                    (object)[
                        'stop' => 'МОСКВА',
                        'arrival_time' => '',
                        'departure_time' => '00:43',
                        'stop_time' => 0
                    ],
                    (object)[
                        'stop' => 'ТВЕРЬ',
                        'arrival_time' => '02:32',
                        'departure_time' => '02:33',
                        'stop_time' => 1
                    ]
                ]
            ]
        ];

        $this->soapClient->method('getTrainRoute')->willReturn($soapResponse);
        $this->repository->method('save')->willReturn(true);

        $result = $this->service->findRoute($params);

        $this->assertNotNull($result);
        $this->assertCount(2, $result['route_list'][0]['stop_list']);
        $this->assertEquals('ТВЕРЬ', $result['route_list'][0]['stop_list'][1]['stop']);
    }

    /**
     * Тест парсинга ответа с объектом остановок
     *
     * @covers ::parseSoapResponse
     * @covers ::parseRoute
     * @covers ::parseStop
     */
    public function testParseSoapResponseWithObjectStops(): void
    {
        $params = [
            'trainNumber' => '016А',
            'fromStation' => '2000000',
            'toStation' => '2004000',
            'day' => '15',
            'month' => '12'
        ];

        $soapResponse = (object)[
            'train_description' => (object)[
                'number' => '016А',
                'name' => '',
                'from' => 'МОСКВА',
                'to' => 'САНКТ-ПЕТЕРБУРГ'
            ],
            'route_list' => (object)[
                'name' => 'ОСНОВНОЙ МАРШРУТ',
                'from' => 'МОСКВА',
                'to' => 'САНКТ-ПЕТЕРБУРГ',
                'stop_list' => (object)[
                    'stop' => 'МОСКВА',
                    'arrival_time' => '',
                    'departure_time' => '00:43',
                    'stop_time' => 0
                ]
            ]
        ];

        $this->soapClient->method('getTrainRoute')->willReturn($soapResponse);
        $this->repository->method('save')->willReturn(true);

        $result = $this->service->findRoute($params);

        $this->assertNotNull($result);
        $this->assertCount(1, $result['route_list'][0]['stop_list']);
        $this->assertEquals('МОСКВА', $result['route_list'][0]['stop_list'][0]['stop']);
    }

    /**
     * Тест пустого ответа от SOAP
     *
     * @covers ::findRoute
     */
    public function testEmptySoapResponse(): void
    {
        $params = [
            'trainNumber' => '016А',
            'fromStation' => '2000000',
            'toStation' => '2004000',
            'day' => '15',
            'month' => '12'
        ];

        $this->soapClient->expects($this->once())
            ->method('getTrainRoute')
            ->willReturn(null);

        $this->logger->expects($this->once())
            ->method('warning')
            ->with($this->stringContains('Пустой ответ'));

        $result = $this->service->findRoute($params);

        $this->assertNull($result);
    }

    /**
     * Тест ошибки при сохранении в БД
     *
     * @covers ::saveRouteToDatabase
     */
    public function testDatabaseSaveError(): void
    {
        $params = [
            'trainNumber' => '016А',
            'fromStation' => '2000000',
            'toStation' => '2004000',
            'day' => '15',
            'month' => '12'
        ];

        $soapResponse = (object)[
            'train_description' => (object)[
                'number' => '016А'
            ]
        ];

        $this->soapClient->method('getTrainRoute')->willReturn($soapResponse);

        $this->repository->expects($this->once())
            ->method('save')
            ->with($this->isInstanceOf(TrainRoute::class))
            ->willThrowException(new \Exception('Database error'));

        $this->logger->expects($this->once())
            ->method('error')
            ->with($this->stringContains('Ошибка сохранения в БД'));

        $result = $this->service->findRoute($params);

        // Должен вернуть данные, даже если не удалось сохранить в БД
        $this->assertNotNull($result);
    }

    /**
     * Тест метода getSoapConfig
     *
     * @covers ::getSoapConfig
     */
    public function testGetSoapConfig(): void
    {
        $result = $this->service->getSoapConfig();

        $this->assertSame($this->soapConfig, $result);
        $this->assertInstanceOf(SoapConfig::class, $result);
    }
}