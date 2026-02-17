<?php

namespace App\Validator;

/**
 * Валидатор запросов для поиска маршрутов поездов
 * 
 * @package App\Validator
 */
class TrainRequestValidator
{
    /**
     * @var array Массив ошибок валидации
     */
    private array $errors = [];
    
    /**
     * Валидация входных данных
     * 
     * @param array $data Данные для валидации
     * @return array Результат валидации
     */
    public function validate(array $data): array
    {
        $this->errors = [];
        
        // Проверка наличия всех полей
        $requiredFields = ['trainNumber', 'fromStation', 'toStation', 'day', 'month'];
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty(trim($data[$field]))) {
                $this->errors[] = "Поле '$field' обязательно для заполнения";
            }
        }
        
        // Если есть ошибки в обязательных полях, дальше не проверяем
        if (!empty($this->errors)) {
            return [
                'valid' => false,
                'errors' => $this->errors
            ];
        }
        
        // Валидация номера поезда
        $this->validateTrainNumber($data['trainNumber']);
        
        // Валидация станций
        $this->validateStation($data['fromStation'], 'отправления');
        $this->validateStation($data['toStation'], 'прибытия');
        
        // Валидация даты
        $this->validateDate((int)$data['day'], (int)$data['month']);
        
        return [
            'valid' => empty($this->errors),
            'errors' => $this->errors
        ];
    }
    
    /**
     * Валидация номера поезда
     * 
     * @param string $trainNumber Номер поезда
     * @return void
     */
    private function validateTrainNumber(string $trainNumber): void
    {
        // Номер поезда должен быть в формате: 3 цифры + буква (например, 016А)
        if (!preg_match('/^\d{3}[А-ЯA-Z]$/u', $trainNumber)) {
            $this->errors[] = 'Номер поезда должен быть в формате: 3 цифры и буква (например: 016А)';
        }
    }
    
    /**
     * Валидация станции
     * 
     * @param string $station Название или код станции
     * @param string $type Тип станции (отправления/прибытия)
     * @return void
     */
    private function validateStation(string $station, string $type): void
    {
        // Если это код станции (только цифры)
        if (is_numeric($station)) {
            if (strlen($station) !== 7) {
                $this->errors[] = "Код станции $type должен содержать 7 цифр";
            }
        } else {
            // Если это название станции
            if (mb_strlen($station) < 3) {
                $this->errors[] = "Название станции $type должно содержать минимум 3 символа";
            }
            
            if (!preg_match('/^[а-яА-ЯёЁ\s-]+$/u', $station)) {
                $this->errors[] = "Название станции $type может содержать только буквы, пробелы и дефисы";
            }
        }
    }
    
    /**
     * Валидация даты
     * 
     * @param int $day День
     * @param int $month Месяц
     * @return void
     */
    private function validateDate(int $day, int $month): void
    {
        // Проверка месяца
        if ($month < 1 || $month > 12) {
            $this->errors[] = 'Месяц должен быть от 1 до 12';
        }
        
        // Проверка дня в зависимости от месяца
        if ($day < 1 || $day > 31) {
            $this->errors[] = 'День должен быть от 1 до 31';
        }
        
        // Проверка на существование даты
        if ($month >= 1 && $month <= 12 && $day >= 1 && $day <= 31) {
            if (!checkdate($month, $day, date('Y'))) {
                $this->errors[] = 'Указана несуществующая дата';
            }
        }
        
        // Проверка на прошедшую дату (опционально)
        $inputDate = \DateTime::createFromFormat('d.m', "$day.$month");
        $currentDate = new \DateTime();

        if ($inputDate && $inputDate < $currentDate) {
            $this->errors[] = 'Дата не может быть в прошлом';
        }
    }
    
    /**
     * Получение ошибок валидации
     * 
     * @return array
     */
    public function getErrors(): array
    {
        return $this->errors;
    }
    
    /**
     * Проверка, является ли строка кодом станции
     * 
     * @param string $value Проверяемое значение
     * @return bool
     */
    public function isStationCode(string $value): bool
    {
        return is_numeric($value) && strlen($value) === 7;
    }
    
    /**
     * Проверка, является ли строка названием станции
     * 
     * @param string $value Проверяемое значение
     * @return bool
     */
    public function isStationName(string $value): bool
    {
        return !is_numeric($value) && mb_strlen($value) >= 3;
    }
}