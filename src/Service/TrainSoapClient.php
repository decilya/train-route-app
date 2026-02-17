<?php

namespace App\Service;

use App\Logger\AppLogger;
use App\Config\SoapConfig;

/**
 * SOAP клиент для работы с API поездов
 *
 * @package App\Service
 */
class TrainSoapClient
{
    /**
     * @var \SoapClient SOAP клиент
     */
    private \SoapClient $client;

    /**
     * @var SoapConfig Конфигурация SOAP
     */
    private SoapConfig $config;

    /**
     * @var AppLogger Логгер
     */
    private AppLogger $logger;

    /**
     * Конструктор SOAP клиента
     *
     * @param AppLogger $logger Логгер
     * @param SoapConfig|null $config Конфигурация (опционально)
     * @throws \SoapFault
     */
    public function __construct(AppLogger $logger, ?SoapConfig $config = null)
    {
        $this->logger = $logger;
        $this->config = $config ?? new SoapConfig();

        $this->initializeClient();
    }

    /**
     * Инициализация SOAP клиента
     *
     * @throws \SoapFault
     */
    private function initializeClient(): void
    {
        try {
            $options = array_merge(
                $this->config->getSoapOptions(),
                [
                    'soap_version' => SOAP_1_1,
                    'encoding' => 'UTF-8'
                ]
            );

            $this->client = new \SoapClient(
                $this->config->getWsdlUrl(),
                $options
            );

            $this->logger->info('SOAP клиент инициализирован', [
                'wsdl' => $this->config->getWsdlUrl(),
                'login' => $this->config->getLogin()
            ]);

        } catch (\SoapFault $e) {
            $this->logger->error('Ошибка инициализации SOAP клиента', [
                'error' => $e->getMessage(),
                'wsdl' => $this->config->getWsdlUrl()
            ]);
            throw $e;
        }
    }

    /**
     * Получение маршрута поезда
     *
     * @param array $params Параметры запроса
     * @return mixed Ответ сервиса
     * @throws \SoapFault
     */
    public function getTrainRoute(array $params)
    {
        try {
            $auth = $this->config->getAuthData();

            // Формируем WsAuth строго по структуре из WSDL
            $wsAuth = [
                'login' => $auth['login'],
                'psw' => $auth['psw'],
                'terminal' => $auth['terminal'],
                'represent_id' => (int)$auth['represent_id'],
                'access_token' => '',  // Обязательное поле, но пустое
                'language' => $auth['language'],
                'currency' => $auth['currency']
            ];

            // Формируем WsTrainTravelInfo
            $travelInfo = [
                'from' => $params['fromStation'],
                'to' => $params['toStation'],
                'day' => (int)$params['day'],
                'month' => (int)$params['month'],
                'time_dep' => '',  // Не используется, но обязательно
                'time_sw' => 0,     // Не используется
                'time_from' => 0,   // Не используется
                'time_to' => 0,     // Не используется
                'number2' => '',    // Не используется
                'provider' => ''     // Не используется
            ];

            // Формируем полный запрос согласно сигнатуре метода
            $request = [
                $wsAuth,                    // WsAuth
                $params['trainNumber'],     // string $train
                $travelInfo                  // WsTrainTravelInfo
            ];

            $this->logger->info('Отправка SOAP запроса', [
                'method' => 'trainRoute',
                'train' => $params['trainNumber'],
                'from' => $params['fromStation'],
                'to' => $params['toStation'],
                'request' => json_encode([
                    'auth' => $wsAuth,
                    'train' => $params['trainNumber'],
                    'travel_info' => $travelInfo
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
            ]);

            // Вызов SOAP метода с правильными параметрами
            $response = $this->client->trainRoute($wsAuth, $params['trainNumber'], $travelInfo);

            $this->logger->info('Получен SOAP ответ', [
                'method' => 'trainRoute',
                'response' => json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
            ]);

            return $response;

        } catch (\SoapFault $e) {
            $this->logger->error('Ошибка SOAP запроса', [
                'method' => 'trainRoute',
                'error' => $e->getMessage(),
                'last_request' => $this->client->__getLastRequest(),
                'last_response' => $this->client->__getLastResponse()
            ]);
            throw $e;
        }
    }

    /**
     * Поиск станций по названию
     *
     * @param string $stationName Название станции
     * @return mixed Ответ сервиса
     * @throws \SoapFault
     */
    public function findStation(string $stationName)
    {
        try {
            $auth = $this->config->getAuthData();

            $wsAuth = [
                'login' => $auth['login'],
                'psw' => $auth['psw'],
                'terminal' => $auth['terminal'],
                'represent_id' => (int)$auth['represent_id'],
                'access_token' => '',
                'language' => $auth['language'],
                'currency' => $auth['currency']
            ];

            $this->logger->info('Поиск станции', [
                'method' => 'getRailStations',
                'station' => $stationName,
                'auth' => $wsAuth
            ]);

            $response = $this->client->getRailStations($wsAuth, $stationName);

            return $response;

        } catch (\SoapFault $e) {
            $this->logger->error('Ошибка поиска станции', [
                'method' => 'getRailStations',
                'station' => $stationName,
                'error' => $e->getMessage(),
                'last_request' => $this->client->__getLastRequest(),
                'last_response' => $this->client->__getLastResponse()
            ]);
            throw $e;
        }
    }

    /**
     * Получить конфигурацию
     *
     * @return SoapConfig
     */
    public function getConfig(): SoapConfig
    {
        return $this->config;
    }
}