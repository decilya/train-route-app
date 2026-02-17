<?php

namespace Tests\Unit\Validator;

use Tests\TestCase;
use App\Validator\TrainRequestValidator;

/**
 * Тесты для валидатора запросов
 *
 * @coversDefaultClass \App\Validator\TrainRequestValidator
 */
class TrainRequestValidatorTest extends TestCase
{
    /**
     * @var TrainRequestValidator
     */
    private TrainRequestValidator $validator;

    /**
     * Установка перед каждым тестом
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new TrainRequestValidator();
    }

    /**
     * Тест валидных данных
     *
     * @covers ::validate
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
     * Тест валидных данных с латинской буквой в номере поезда
     *
     * @covers ::validate
     */
    public function testValidDataWithLatinLetter(): void
    {
        $data = [
            'trainNumber' => '016A',  // Латинская A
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
     *
     * @covers ::validate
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
     * Тест валидной даты 29 февраля в високосный год
     *
     * @covers ::validate
     */
    public function testValidLeapYearDate(): void
    {
        $year = (int)date('Y');
        $isLeapYear = ($year % 4 == 0 && $year % 100 != 0) || $year % 400 == 0;

        // Пропускаем тест, если год не високосный
        if (!$isLeapYear) {
            $this->markTestSkipped('Текущий год не високосный');
        }

        $data = [
            'trainNumber' => '016А',
            'fromStation' => 'Москва',
            'toStation' => 'Санкт-Петербург',
            'day' => '29',
            'month' => '2'
        ];

        $result = $this->validator->validate($data);

        $this->assertTrue($result['valid']);
        $this->assertEmpty($result['errors']);
    }

    /**
     * Тест неверного формата номера поезда
     *
     * @covers ::validate
     * @dataProvider invalidTrainNumberProvider
     */
    public function testInvalidTrainNumber(string $trainNumber): void
    {
        $data = [
            'trainNumber' => $trainNumber,
            'fromStation' => 'Москва',
            'toStation' => 'Санкт-Петербург',
            'day' => '15',
            'month' => '12'
        ];

        $result = $this->validator->validate($data);

        $this->assertFalse($result['valid']);

        if (empty($trainNumber)) {
            $this->assertStringContainsString('Поле \'trainNumber\' обязательно', implode(' ', $result['errors']));
        } else {
            $this->assertStringContainsString('Номер поезда должен быть в формате', implode(' ', $result['errors']));
        }
    }

    /**
     * Провайдер данных для теста неверного номера поезда
     */
    public function invalidTrainNumberProvider(): array
    {
        return [
            ['16A'],           // Слишком короткий (2 цифры + буква)
            ['016-А'],         // С дефисом
            ['016АБ'],         // Две буквы
            ['abcd'],          // Только буквы
            ['1234'],          // Только цифры
            ['@#$%'],          // Спецсимволы
            ['016 А'],         // С пробелом
            ['']               // Пустой
        ];
    }

    /**
     * Тест неверного формата названия станции
     *
     * @covers ::validate
     * @dataProvider invalidStationNameProvider
     */
    public function testInvalidStationName(string $stationName): void
    {
        $data = [
            'trainNumber' => '016А',
            'fromStation' => $stationName,
            'toStation' => 'Санкт-Петербург',
            'day' => '15',
            'month' => '12'
        ];

        $result = $this->validator->validate($data);

        $this->assertFalse($result['valid']);

        if (empty($stationName)) {
            $this->assertStringContainsString('Поле \'fromStation\' обязательно', implode(' ', $result['errors']));
        } elseif (ctype_digit($stationName)) {
            $this->assertStringContainsString('Код станции', implode(' ', $result['errors']));
        } else {
            $this->assertStringContainsString('Название станции', implode(' ', $result['errors']));
        }
    }

    /**
     * Провайдер данных для теста неверного названия станции
     */
    public function invalidStationNameProvider(): array
    {
        return [
            ['М'],              // Одна буква
            ['Москва123'],      // С цифрами
            ['Москва@'],        // Со спецсимволами
            ['Москва_1'],       // С подчеркиванием
            ['12345'],          // Только цифры (не 7 цифр)
            ['']                // Пустая
        ];
    }

    /**
     * Тест неверного формата кода станции
     *
     * @covers ::validate
     * @dataProvider invalidStationCodeProvider
     */
    public function testInvalidStationCode(string $stationCode): void
    {
        $data = [
            'trainNumber' => '016А',
            'fromStation' => $stationCode,
            'toStation' => '2004000',
            'day' => '15',
            'month' => '12'
        ];

        $result = $this->validator->validate($data);

        $this->assertFalse($result['valid']);

        if (empty($stationCode)) {
            $this->assertStringContainsString('Поле \'fromStation\' обязательно', implode(' ', $result['errors']));
        } elseif (!ctype_digit($stationCode)) {
            $this->assertStringContainsString('Название станции', implode(' ', $result['errors']));
        } elseif (strlen($stationCode) !== 7) {
            $this->assertStringContainsString('Код станции', implode(' ', $result['errors']));
        }
    }

    /**
     * Провайдер данных для теста неверного кода станции
     */
    public function invalidStationCodeProvider(): array
    {
        return [
            ['200'],            // Слишком короткий
            ['20000000'],       // Слишком длинный
            ['200000A'],        // С буквой
            ['20 0000'],        // С пробелом
            ['ABCDEFG'],        // Буквы
            ['']                // Пустой
        ];
    }

    /**
     * Тест неверного дня
     *
     * @covers ::validate
     * @dataProvider invalidDayProvider
     */
    public function testInvalidDay($day): void
    {
        $data = [
            'trainNumber' => '016А',
            'fromStation' => 'Москва',
            'toStation' => 'Санкт-Петербург',
            'day' => $day,
            'month' => '12'
        ];

        $result = $this->validator->validate($data);

        $this->assertFalse($result['valid']);

        if ($day === '' || $day === null) {
            $this->assertStringContainsString('Поле \'day\' обязательно', implode(' ', $result['errors']));
        } else {
            $this->assertStringContainsString('День должен быть от 1 до 31', implode(' ', $result['errors']));
        }
    }

    /**
     * Провайдер данных для теста неверного дня
     */
    public function invalidDayProvider(): array
    {
        return [
            [0],
            [32],
            [-1],
            ['0'],
            ['32'],
            ['abc'],
            ['']
        ];
    }

    /**
     * Тест неверного месяца
     *
     * @covers ::validate
     * @dataProvider invalidMonthProvider
     */
    public function testInvalidMonth($month): void
    {
        $data = [
            'trainNumber' => '016А',
            'fromStation' => 'Москва',
            'toStation' => 'Санкт-Петербург',
            'day' => '15',
            'month' => $month
        ];

        $result = $this->validator->validate($data);

        $this->assertFalse($result['valid']);

        if ($month === '' || $month === null) {
            $this->assertStringContainsString('Поле \'month\' обязательно', implode(' ', $result['errors']));
        } else {
            $this->assertStringContainsString('Месяц должен быть от 1 до 12', implode(' ', $result['errors']));
        }
    }

    /**
     * Провайдер данных для теста неверного месяца
     */
    public function invalidMonthProvider(): array
    {
        return [
            [0],
            [13],
            [-1],
            ['0'],
            ['13'],
            ['abc'],
            ['']
        ];
    }

    /**
     * Тест несуществующей даты
     *
     * @covers ::validate
     * @dataProvider invalidDateProvider
     */
    public function testInvalidDate(int $day, int $month): void
    {
        $data = [
            'trainNumber' => '016А',
            'fromStation' => 'Москва',
            'toStation' => 'Санкт-Петербург',
            'day' => (string)$day,
            'month' => (string)$month
        ];

        $result = $this->validator->validate($data);

        $this->assertFalse($result['valid']);
        $this->assertStringContainsString('несуществующая дата', implode(' ', $result['errors']));
    }

    /**
     * Провайдер данных для теста несуществующей даты
     */
    public function invalidDateProvider(): array
    {
        return [
            [31, 4],    // 31 апреля
            [31, 6],    // 31 июня
            [31, 9],    // 31 сентября
            [31, 11],   // 31 ноября
            [30, 2],    // 30 февраля
            [29, 2],    // 29 февраля (будет проверяться отдельно)
        ];
    }

    /**
     * Тест метода isStationCode
     *
     * @covers ::isStationCode
     * @dataProvider stationCodeProvider
     */
    public function testIsStationCode(string $value, bool $expected): void
    {
        $result = $this->validator->isStationCode($value);
        $this->assertEquals($expected, $result);
    }

    /**
     * Провайдер данных для теста isStationCode
     */
    public function stationCodeProvider(): array
    {
        return [
            ['2000000', true],
            ['2004000', true],
            ['1234567', true],
            ['200', false],
            ['20000000', false],
            ['Москва', false],
            ['200000A', false],
            ['', false]
        ];
    }

    /**
     * Тест метода isStationName
     *
     * @covers ::isStationName
     * @dataProvider stationNameProvider
     */
    public function testIsStationName(string $value, bool $expected): void
    {
        $result = $this->validator->isStationName($value);
        $this->assertEquals($expected, $result);
    }

    /**
     * Провайдер данных для теста isStationName
     */
    public function stationNameProvider(): array
    {
        return [
            ['Москва', true],
            ['Санкт-Петербург', true],
            ['М', false],
            ['Москва123', false],
            ['2000000', false],
            ['', false]
        ];
    }
}