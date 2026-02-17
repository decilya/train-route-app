<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Поиск маршрутов поездов</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🚂 Поиск маршрутов поездов</h1>
            <p>Введите параметры для поиска маршрута</p>
        </div>
        
        <div class="content">
            <!-- Контейнер для сообщений -->
            <div id="messageContainer"></div>
            
            <!-- Форма поиска -->
            <form id="searchForm" class="search-form">
                <div class="form-group">
                    <label for="trainNumber">Номер поезда *</label>
                    <input type="text" 
                           id="trainNumber" 
                           name="trainNumber" 
                           placeholder="Например: 016А"
                           required>
                </div>
                
                <div class="form-group">
                    <label for="fromStation">Станция отправления *</label>
                    <input type="text" 
                           id="fromStation" 
                           name="fromStation" 
                           placeholder="Название или код станции"
                           required>
                </div>
                
                <div class="form-group">
                    <label for="toStation">Станция прибытия *</label>
                    <input type="text" 
                           id="toStation" 
                           name="toStation" 
                           placeholder="Название или код станции"
                           required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="day">День *</label>
                        <input type="number" 
                               id="day" 
                               name="day" 
                               min="1" 
                               max="31" 
                               placeholder="1-31"
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label for="month">Месяц *</label>
                        <input type="number" 
                               id="month" 
                               name="month" 
                               min="1" 
                               max="12" 
                               placeholder="1-12"
                               required>
                    </div>
                </div>
                
                <button type="submit" class="btn-search">
                    Найти маршрут
                </button>
            </form>
            
            <!-- Секция с результатами -->
            <div id="resultSection" class="result-section hidden">
                <h2>Результаты поиска</h2>
                
                <div class="train-info">
                    <h3>Информация о поезде</h3>
                    <div id="trainInfo"></div>
                </div>
                
                <div class="route-list">
                    <h3>Маршрут следования</h3>
                    <div id="routeContainer"></div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="/js/app.js"></script>
</body>
</html>