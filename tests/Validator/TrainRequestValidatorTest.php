<?php

namespace Tests\Validator;

use PHPUnit\Framework\TestCase;
use App\Validator\TrainRequestValidator;

/**
 * Тесты для валидатора запросов
 * 
 * @package Tests\Validator
 */
class TrainRequestValidatorTest extends TestCase
{
    /**
     * @var TrainRequestValidator
     */
    private TrainRequestValidator $validator;
    
    /**
     * Установка перед тестами
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new TrainRequestValidator();
    }
    
    /**
     * Тест валидных данных
     */
    public function testValidData(): void
    {
        $data = [
            'trainNumber' => '016А',
            'fromStation' => 'Москва',
            'toStation' => 'Санкт-Петербург',
            'day' => '15',
            'month' => '12'
        ];
        
        $result = $this->validator->validate($data);
        
        $this->assertTrue($result['valid']);
        $this->assertEmpty($result['errors']);
    }
    
    /**
     * Тест валидных данных с кодами станций
     */
    public function testValidDataWithStationCodes(): void
    {
        $data = [
            'trainNumber' => '016А',
            'fromStation' => '2000000',
            'toStation' => '2004000',
            'day' => '15',
            'month' => '12'
        ];
        
        $result = $this->validator->validate($data);
        
        $this->assertTrue($result['valid']);
        $this->assertEmpty($result['errors']);
    }
    
    /**
     * Тест отсутствующих полей
     */
    public function testMissingFields(): void
    {
        $data = [
            'trainNumber' => '016А',
            'fromStation' => 'Москва'
        ];
        
        $result = $this->validator->validate($data);
        
        $this->assertFalse($result['valid']);
        $this->assertNotEmpty($result['errors']);
        $this->assertStringContainsString('toStation', implode(' ', $result['errors']));
    }
    
    /**
     * Тест неверного формата номера поезда
     */
    public function testInvalidTrainNumber(): void
    {
        $data = [
            'trainNumber' => '16A',
            'fromStation' => 'Москва',
            'toStation' => 'Санкт-Петербург',
            'day' => '15',
            'month' => '12'
        ];
        
        $result = $this->validator->validate($data);
        
        $this->assertFalse($result['valid']);
        $this->assertStringContainsString('Номер поезда', implode(' ', $result['errors']));
    }
    
    /**
     * Тест неверного формата названия станции
     */
    public function testInvalidStationName(): void
    {
        $data = [
            'trainNumber' => '016А',
            'fromStation' => 'М',
            'toStation' => 'Санкт-Петербург',
            'day' => '15',
            'month' => '12'
        ];
        
        $result = $this->validator->validate($data);
        
        $this->assertFalse($result['valid']);
        $this->assertStringContainsString('Название станции отправления', implode(' ', $result['errors']));
    }
    
    /**
     * Тест неверного формата кода станции
     */
    public function testInvalidStationCode(): void
    {
        $data = [
            'trainNumber' => '016А',
            'fromStation' => '200',
            'toStation' => '2004000',
            'day' => '15',
            'month' => '12'
        ];
        
        $result = $this->validator->validate($data);
        
        $this->assertFalse($result['valid']);
        $this->assertStringContainsString('Код станции отправления', implode(' ', $result['errors']));
    }
    
    /**
     * Тест неверного дня
     */
    public function testInvalidDay(): void
    {
        $data = [
            'trainNumber' => '016А',
            'fromStation' => 'Москва',
            'toStation' => 'Санкт-Петербург',
            'day' => '32',
            'month' => '12'
        ];
        
        $result = $this->validator->validate($data);
        
        $this->assertFalse($result['valid']);
        $this->assertStringContainsString('День должен быть от 1 до 31', implode(' ', $result['errors']));
    }
    
    /**
     * Тест неверного месяца
     */
    public function testInvalidMonth(): void
    {
        $data = [
            'trainNumber' => '016А',
            'fromStation' => 'Москва',
            'toStation' => 'Санкт-Петербург',
            'day' => '15',
            'month' => '13'
        ];
        
        $result = $this->validator->validate($data);
        
        $this->assertFalse($result['valid']);
        $this->assertStringContainsString('Месяц должен быть от 1 до 12', implode(' ', $result['errors']));
    }
    
    /**
     * Тест несуществующей даты
     */
    public function testInvalidDate(): void
    {
        $data = [
            'trainNumber' => '016А',
            'fromStation' => 'Москва',
            'toStation' => 'Санкт-Петербург',
            'day' => '31',
            'month' => '2'
        ];
        
        $result = $this->validator->validate($data);
        
        $this->assertFalse($result['valid']);
        $this->assertStringContainsString('несуществующая дата', implode(' ', $result['errors']));
    }
    
    /**
     * Тест пустых полей
     */
    public function testEmptyFields(): void
    {
        $data = [
            'trainNumber' => '',
            'fromStation' => '   ',
            'toStation' => 'Санкт-Петербург',
            'day' => '15',
            'month' => '12'
        ];
        
        $result = $this->validator->validate($data);
        
        $this->assertFalse($result['valid']);
        $this->assertStringContainsString('trainNumber', implode(' ', $result['errors']));
        $this->assertStringContainsString('fromStation', implode(' ', $result['errors']));
    }
}