# Приложение для поиска маршрутов поездов

![Интерфейс приложения](public/img/index.jpeg)

*Главный экран приложения поиска маршрутов поездов*


![Результаты поиска](public/img/index-2.jpeg)

*Главный экран приложения поиска маршрутов поездов*

## Описание
Web-приложение для поиска маршрутов поездов через SOAP API. Позволяет по номеру поезда, станциям отправления/прибытия и дате получить полный маршрут следования.

## Технологии
- PHP 8.2
- MySQL 8
- Docker
- SOAP
- MVC архитектура
- Сервисный слой 
- Работа с БД через репозитории (+ этим реализованы принципы SOLID) 
- Unit тесты

## Установка

### Предварительные требования
- Docker
- Docker Compose
- Git

### Шаги по установке

1. Клонировать репозиторий:
```bash
git clone https://github.com/decilya/train-route-app.git
cd train-route-app
```

2. Создать файл .env (если не создан)

3. Запустить контейнеры:
```bash
docker-compose up -d
```

4. Установить зависимости через Composer:
```bash
docker-compose exec php composer install
```

5. Открыть в браузере: http://localhost:8080
   
Тесты

Установка PHPUnit
```bash
docker-compose exec php composer require --dev phpunit/phpunit
```

Запуск unit тестов
```bash
docker-compose exec php composer test:unit
```

Запуск только теста валидации 
```bash
docker-compose exec php vendor/bin/phpunit tests/Unit/Validator/TrainRequestValidatorTest.php
```

![Unit тест валидации](public/img/test-valid.jpeg)

*Unit тест валидации*


![Unit тесты](public/img/test-unut.jpeg)

*Все unit тесты*




