<?php

namespace App\Controller;

use App\Service\TrainRouteService;
use App\Validator\TrainRequestValidator;
use App\Logger\AppLogger;
use App\Config\SoapConfig;

/**
 * Контроллер для работы с поездами
 *
 * @package App\Controller
 */
class TrainController
{
    /**
     * @var TrainRouteService Сервис для работы с маршрутами поездов
     */
    private TrainRouteService $trainService;

    /**
     * @var TrainRequestValidator Валидатор запросов
     */
    private TrainRequestValidator $validator;

    /**
     * @var AppLogger Логгер
     */
    private AppLogger $logger;

    /**
     * @var SoapConfig Конфигурация SOAP
     */
    private SoapConfig $soapConfig;

    /**
     * Конструктор контроллера
     *
     * @param AppLogger $logger Логгер
     * @param SoapConfig|null $soapConfig Конфигурация SOAP (опционально)
     */
    public function __construct(AppLogger $logger, ?SoapConfig $soapConfig = null)
    {
        $this->logger = $logger;
        $this->soapConfig = $soapConfig ?? new SoapConfig();
        $this->validator = new TrainRequestValidator();
        $this->trainService = new TrainRouteService($logger, $this->soapConfig);
    }
    /**
     * Получение маршрута поезда
     * 
     * @return void
     */
    public function getRoute(): void
    {
        // Устанавливаем заголовки для JSON ответа
        header('Content-Type: application/json');
        
        try {
            // Получаем данные из запроса
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                throw new \InvalidArgumentException('Неверный формат данных');
            }
            
            $this->logger->info('Получен запрос на поиск маршрута', $input);
            
            // Валидация входных данных
            $validationResult = $this->validator->validate($input);
            
            if (!$validationResult['valid']) {
                $this->logger->warning('Ошибка валидации', $validationResult['errors']);
                echo json_encode([
                    'success' => false,
                    'error' => $validationResult['errors']
                ]);
                return;
            }
            
            // Поиск маршрута
            $routeData = $this->trainService->findRoute($input);
            
            if ($routeData) {
                $this->logger->info('Маршрут успешно найден', ['train' => $input['trainNumber']]);
                echo json_encode($routeData);
            } else {
                $this->logger->warning('Маршрут не найден', $input);
                echo json_encode([
                    'success' => false,
                    'error' => 'Маршрут не найден'
                ]);
            }
            
        } catch (\SoapFault $e) {
            $this->logger->error('Ошибка SOAP соединения', ['error' => $e->getMessage()]);
            echo json_encode([
                'success' => false,
                'error' => 'Ошибка соединения с сервисом'
            ]);
        } catch (\Exception $e) {
            $this->logger->error('Общая ошибка', ['error' => $e->getMessage()]);
            echo json_encode([
                'success' => false,
                'error' => 'Произошла внутренняя ошибка сервера'
            ]);
        }
    }
}