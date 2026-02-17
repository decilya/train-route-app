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
            if (!isset($data[$field]) || trim((string)$data[$field]) === '') {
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
        // Буква может быть русской или латинской
        if (!preg_match('/^\d{3}[A-ZА-Я]$/ui', $trainNumber)) {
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
        // Очищаем строку от пробелов для проверки
        $cleanStation = trim($station);

        // Если это код станции (только цифры)
        if (ctype_digit($cleanStation)) {
            if (strlen($cleanStation) !== 7) {
                $this->errors[] = "Код станции $type должен содержать 7 цифр";
            }
        } else {
            // Если это название станции
            if (mb_strlen($cleanStation) < 3) {
                $this->errors[] = "Название станции $type должно содержать минимум 3 символа";
            }

            if (!preg_match('/^[а-яА-ЯёЁ\s-]+$/u', $cleanStation)) {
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
            return;
        }

        // Проверка дня
        if ($day < 1 || $day > 31) {
            $this->errors[] = 'День должен быть от 1 до 31';
            return;
        }

        // Проверка на существование даты
        if (!$this->isValidDate($day, $month)) {
            $this->errors[] = 'Указана несуществующая дата';
        }
    }

    /**
     * Проверка существования даты
     *
     * @param int $day
     * @param int $month
     * @return bool
     */
    private function isValidDate(int $day, int $month): bool
    {
        // Массив дней в месяцах для невисокосного года
        $daysInMonth = [
            1 => 31, 2 => 28, 3 => 31, 4 => 30, 5 => 31, 6 => 30,
            7 => 31, 8 => 31, 9 => 30, 10 => 31, 11 => 30, 12 => 31
        ];

        // Проверка февраля в високосный год
        if ($month == 2 && $day == 29) {
            $year = (int)date('Y');
            // Проверка на високосный год
            return ($year % 4 == 0 && $year % 100 != 0) || $year % 400 == 0;
        }

        return $day <= $daysInMonth[$month];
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
        return ctype_digit($value) && strlen($value) === 7;
    }

    /**
     * Проверка, является ли строка названием станции
     *
     * @param string $value Проверяемое значение
     * @return bool
     */
    public function isStationName(string $value): bool
    {
        return !ctype_digit($value) && mb_strlen($value) >= 3 && preg_match('/^[а-яА-ЯёЁ\s-]+$/u', $value);
    }
}