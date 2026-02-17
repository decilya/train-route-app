<?php

namespace App\Service;

use App\Repository\RepositoryFactory;
use App\Repository\TrainRouteRepository;
use App\Model\TrainRoute;
use App\Logger\AppLogger;
use App\Config\SoapConfig;

/**
 * Сервис для работы с маршрутами поездов
 *
 * @package App\Service
 */
class TrainRouteService
{
    /**
     * @var TrainSoapClient SOAP клиент
     */
    private TrainSoapClient $soapClient;

    /**
     * @var TrainRouteRepository Репозиторий маршрутов
     */
    private TrainRouteRepository $repository;

    /**
     * @var AppLogger Логгер
     */
    private AppLogger $logger;

    /**
     * @var SoapConfig Конфигурация SOAP
     */
    private SoapConfig $soapConfig;

    /**
     * Конструктор сервиса
     *
     * @param AppLogger $logger Логгер
     * @param SoapConfig|null $soapConfig Конфигурация SOAP (опционально)
     */
    public function __construct(AppLogger $logger, ?SoapConfig $soapConfig = null)
    {
        $this->logger = $logger;
        $this->soapConfig = $soapConfig ?? new SoapConfig();
        $this->soapClient = new TrainSoapClient($logger, $this->soapConfig);
        $this->repository = RepositoryFactory::createTrainRouteRepository();
    }

    /**
     * Поиск маршрута поезда
     *
     * @param array $params Параметры поиска
     * @return array|null Данные маршрута
     */
    public function findRoute(array $params): ?array
    {
        try {
            // Получаем коды станций, если переданы названия
            if (!is_numeric($params['fromStation'])) {
                $fromCode = $this->findStationCode($params['fromStation']);
                if (!$fromCode) {
                    $this->logger->warning('Станция отправления не найдена', [
                        'station' => $params['fromStation']
                    ]);
                    return null;
                }
                $params['fromStation'] = $fromCode;
            }

            if (!is_numeric($params['toStation'])) {
                $toCode = $this->findStationCode($params['toStation']);
                if (!$toCode) {
                    $this->logger->warning('Станция назначения не найдена', [
                        'station' => $params['toStation']
                    ]);
                    return null;
                }
                $params['toStation'] = $toCode;
            }

            // Получаем данные из SOAP сервиса
            $soapResponse = $this->soapClient->getTrainRoute($params);

            $this->logger->info('SOAP ответ получен', [
                'raw_response' => json_encode($soapResponse)
            ]);

            if (!$soapResponse) {
                $this->logger->warning('Пустой ответ от SOAP сервиса');
                return null;
            }

            // Проверяем наличие ошибки в ответе
            if (isset($soapResponse->error)) {
                $this->logger->error('SOAP сервис вернул ошибку', [
                    'error' => $soapResponse->error
                ]);
                return null;
            }

            // Преобразуем ответ в массив - теперь без return
            $routeData = $this->parseSoapResponse($soapResponse);

            // Сохраняем в базу данных
            $this->saveRouteToDatabase($routeData, $params);

            return $routeData;

        } catch (\SoapFault $e) {
            $this->logger->error('Ошибка SOAP в сервисе поиска маршрута', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        } catch (\Exception $e) {
            $this->logger->error('Общая ошибка в сервисе поиска маршрута', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }

    /**
     * Поиск кода станции по названию
     *
     * @param string $stationName Название станции
     * @return string|null Код станции
     */
    private function findStationCode(string $stationName): ?string
    {
        try {
            $response = $this->soapClient->findStation($stationName);

            $this->logger->info('Ответ поиска станции', [
                'station' => $stationName,
                'response' => json_encode($response)
            ]);

            if ($response && isset($response->return)) {
                // Проверяем разные возможные структуры ответа
                if (isset($response->return->item)) {
                    // Если это массив станций
                    if (is_array($response->return->item) && !empty($response->return->item)) {
                        return (string)$response->return->item[0]->code;
                    } elseif (is_object($response->return->item)) {
                        return (string)$response->return->item->code;
                    }
                } elseif (isset($response->return->code)) {
                    // Если код напрямую
                    return (string)$response->return->code;
                }
            }

            return null;

        } catch (\Exception $e) {
            $this->logger->error('Ошибка поиска станции', [
                'station' => $stationName,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Парсинг SOAP ответа
     *
     * @param object $response Объект ответа
     * @return array Данные маршрута
     */
    private function parseSoapResponse($response): array
    {
        $result = [];

        $data = $response;

        // Парсим информацию о поезде
        if (isset($data->train_description)) {
            $trainDesc = $data->train_description;
            $result['train_description'] = [
                'number' => (string)($trainDesc->number ?? ''),
                'name' => (string)($trainDesc->name ?? ''),
                'from' => (string)($trainDesc->from ?? ''),
                'to' => (string)($trainDesc->to ?? ''),
                'departure_date' => (string)($trainDesc->departure_date ?? ''),
                'arrival_date' => (string)($trainDesc->arrival_date ?? ''),
                'travel_time' => (string)($trainDesc->travel_time ?? ''),
                'distance' => (string)($trainDesc->distance ?? ''),
                'category' => (string)($trainDesc->category ?? ''),
                'category_desc' => (string)($trainDesc->category_desc ?? '')
            ];
        }

        // Парсим список маршрутов
        if (isset($data->route_list)) {
            $routeList = $data->route_list;

            if (is_array($routeList)) {
                $result['route_list'] = array_map([$this, 'parseRoute'], $routeList);
            } else {
                $result['route_list'] = [$this->parseRoute($routeList)];
            }
        }

        return $result;
    }

    /**
     * Парсинг одного маршрута
     *
     * @param object $route Объект маршрута
     * @return array Данные маршрута
     */
    private function parseRoute($route): array
    {
        $parsedRoute = [
            'name' => (string)($route->name ?? ''),
            'from' => (string)($route->from ?? ''),
            'to' => (string)($route->to ?? ''),
            'stop_list' => []
        ];

        // Парсим список остановок
        if (isset($route->stop_list)) {
            $stopList = $route->stop_list;

            if (is_array($stopList)) {
                $parsedRoute['stop_list'] = array_map([$this, 'parseStop'], $stopList);
            } else {
                // Если это один объект, преобразуем в массив
                $parsedRoute['stop_list'] = [$this->parseStop($stopList)];
            }
        }

        return $parsedRoute;
    }

    /**
     * Парсинг остановки
     *
     * @param object $stop Объект остановки
     * @return array Данные остановки
     */
    private function parseStop($stop): array
    {
        return [
            'stop' => (string)($stop->stop ?? ''),
            'arrival_time' => (string)($stop->arrival_time ?? ''),
            'departure_time' => (string)($stop->departure_time ?? ''),
            'stop_time' => (string)($stop->stop_time ?? '0')
        ];
    }

    /**
     * Сохранение маршрута в базу данных
     *
     * @param array $routeData Данные маршрута
     * @param array $params Параметры запроса
     * @return void
     */
    private function saveRouteToDatabase(array $routeData, array $params): void
    {
        try {
            $trainRoute = new TrainRoute();
            $trainRoute->setTrainNumber($params['trainNumber'])
                ->setFromStation($params['fromStation'])
                ->setToStation($params['toStation'])
                ->setDepartureDay((int)$params['day'])
                ->setDepartureMonth((int)$params['month'])
                ->setRouteData(json_encode($routeData, JSON_UNESCAPED_UNICODE))
                ->setCreatedAt(new \DateTime());

            $this->repository->save($trainRoute);

            $this->logger->info('Маршрут сохранен в БД', [
                'train' => $params['trainNumber']
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Ошибка сохранения в БД', [
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Получить конфигурацию SOAP
     *
     * @return SoapConfig
     */
    public function getSoapConfig(): SoapConfig
    {
        return $this->soapConfig;
    }
}