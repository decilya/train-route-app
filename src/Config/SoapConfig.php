<?php

namespace App\Config;

/**
 * Конфигурация SOAP клиента
 * 
 * @package App\Config
 */
class SoapConfig
{
    /**
     * @var string Логин
     */
    private string $login;
    
    /**
     * @var string Пароль
     */
    private string $password;
    
    /**
     * @var string Терминал
     */
    private string $terminal;
    
    /**
     * @var int ID представителя
     */
    private int $representId;
    
    /**
     * @var string Язык
     */
    private string $language;
    
    /**
     * @var string Валюта
     */
    private string $currency;
    
    /**
     * @var string URL WSDL сервиса
     */
    private string $wsdlUrl;
    
    /**
     * Конструктор конфигурации SOAP
     * 
     * @param array $config
     */
    public function __construct(array $config = [])
    {
        $this->login = $config['login'] ?? getenv('SOAP_LOGIN') ?: 'test';
        $this->password = $config['password'] ?? getenv('SOAP_PASSWORD') ?: 'bYKoDO2it';
        $this->terminal = $config['terminal'] ?? getenv('SOAP_TERMINAL') ?: 'htk_test';
        $this->representId = (int)($config['represent_id'] ?? getenv('SOAP_REPRESENT_ID') ?: 22400);
        $this->language = $config['language'] ?? getenv('SOAP_LANGUAGE') ?: 'RU';
        $this->currency = $config['currency'] ?? getenv('SOAP_CURRENCY') ?: 'RUB';
        $this->wsdlUrl = $config['wsdl_url'] ?? getenv('SOAP_WSDL') ?: 'https://test-api.starliner.ru/Api/connect/Soap/Train/1.1.0?wsdl';
    }
    
    /**
     * Получить данные для аутентификации
     * 
     * @return array
     */
    public function getAuthData(): array
    {
        return [
            'login' => $this->login,
            'psw' => $this->password,
            'terminal' => $this->terminal,
            'represent_id' => $this->representId,
            'language' => $this->language,
            'currency' => $this->currency
        ];
    }
    
    /**
     * Получить логин
     * 
     * @return string
     */
    public function getLogin(): string
    {
        return $this->login;
    }
    
    /**
     * Получить пароль
     * 
     * @return string
     */
    public function getPassword(): string
    {
        return $this->password;
    }
    
    /**
     * Получить терминал
     * 
     * @return string
     */
    public function getTerminal(): string
    {
        return $this->terminal;
    }
    
    /**
     * Получить ID представителя
     * 
     * @return int
     */
    public function getRepresentId(): int
    {
        return $this->representId;
    }
    
    /**
     * Получить язык
     * 
     * @return string
     */
    public function getLanguage(): string
    {
        return $this->language;
    }
    
    /**
     * Получить валюту
     * 
     * @return string
     */
    public function getCurrency(): string
    {
        return $this->currency;
    }
    
    /**
     * Получить URL WSDL
     * 
     * @return string
     */
    public function getWsdlUrl(): string
    {
        return $this->wsdlUrl;
    }
    
    /**
     * Получить опции
     * 
     * @return array
     */
    public function getSoapOptions(): array
    {
        return [
            'trace' => true,
            'exceptions' => true,
            'cache_wsdl' => \WSDL_CACHE_NONE,
            'stream_context' => stream_context_create([
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false
                ]
            ])
        ];
    }
}