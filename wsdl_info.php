<?php

try {
    $wsdl = 'https://test-api.starliner.ru/Api/connect/Soap/Train/1.1.0?wsdl';
    $client = new SoapClient($wsdl, [
        'trace' => 1,
        'exceptions' => 1,
        'cache_wsdl' => WSDL_CACHE_NONE
    ]);

    echo "=== Функции ===\n";
    print_r($client->__getFunctions());

    echo "\n=== Типы ===\n";
    print_r($client->__getTypes());

    echo "\n=== Последний запрос (для примера) ===\n";
    // Попробуем сделать тестовый запрос, чтобы увидеть структуру
    try {
        $result = $client->trainRoute([
            'auth' => [
                'login' => 'test',
                'psw' => 'bYKoDO2it',
                'terminal' => 'htk_test',
                'represent_id' => 22400
            ],
            'train' => '016А',
            'from' => '2000000',
            'to' => '2004000',
            'day' => 15,
            'month' => 12
        ]);
    } catch (Exception $e) {
        echo "Ошибка: " . $e->getMessage() . "\n";
        echo "\nПоследний запрос:\n";
        echo $client->__getLastRequest();
        echo "\n\nПоследний ответ:\n";
        echo $client->__getLastResponse();
    }

} catch (Exception $e) {
    echo "Ошибка: " . $e->getMessage() . "\n";
}