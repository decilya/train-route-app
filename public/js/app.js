/**
 * JavaScript приложения для поиска маршрутов поездов
 */

class TrainRouteApp {
    constructor() {
        this.form = document.getElementById('searchForm');
        this.resultSection = document.getElementById('resultSection');
        this.messageContainer = document.getElementById('messageContainer');
        this.trainInfo = document.getElementById('trainInfo');
        this.routeContainer = document.getElementById('routeContainer');

        this.initEventListeners();
    }

    /**
     * Инициализация обработчиков событий
     */
    initEventListeners() {
        this.form.addEventListener('submit', (e) => this.handleSubmit(e));
    }

    /**
     * Обработка отправки формы
     * @param {Event} e
     */
    async handleSubmit(e) {
        e.preventDefault();

        // Очищаем предыдущие сообщения
        this.clearMessages();

        // Валидация формы на клиенте
        if (!this.validateForm()) {
            return;
        }

        // Показываем индикатор загрузки
        this.showLoading();

        // Собираем данные формы
        const formData = new FormData(this.form);
        const data = {
            trainNumber: formData.get('trainNumber'),
            fromStation: formData.get('fromStation'),
            toStation: formData.get('toStation'),
            day: formData.get('day'),
            month: formData.get('month')
        };

        try {
            // Отправляем AJAX запрос
            const response = await this.sendRequest(data);

            // Обрабатываем ответ
            this.handleResponse(response);
        } catch (error) {
            this.showError('Произошла ошибка при отправке запроса: ' + error.message);
            console.error('Error:', error);
        } finally {
            this.hideLoading();
        }
    }

    /**
     * Валидация формы
     * @returns {boolean}
     */
    validateForm() {
        const inputs = this.form.querySelectorAll('input[required]');
        let isValid = true;

        // Сброс ошибок
        inputs.forEach(input => {
            input.classList.remove('error');
        });

        // Проверка на пустые поля
        inputs.forEach(input => {
            if (!input.value.trim()) {
                input.classList.add('error');
                isValid = false;
            }
        });

        if (!isValid) {
            this.showError('Заполните все обязательные поля');
            return false;
        }

        // Проверка номера поезда (формат: цифры + буква)
        const trainNumber = document.getElementById('trainNumber').value.trim();
        // Более мягкая валидация: может содержать цифры и буквы
        if (trainNumber && !/^[0-9А-ЯA-Z]+$/u.test(trainNumber)) {
            document.getElementById('trainNumber').classList.add('error');
            this.showError('Номер поезда может содержать только цифры и буквы');
            return false;
        }

        // Проверка дня (1-31)
        const day = parseInt(document.getElementById('day').value);
        if (isNaN(day) || day < 1 || day > 31) {
            document.getElementById('day').classList.add('error');
            this.showError('День должен быть от 1 до 31');
            return false;
        }

        // Проверка месяца (1-12)
        const month = parseInt(document.getElementById('month').value);
        if (isNaN(month) || month < 1 || month > 12) {
            document.getElementById('month').classList.add('error');
            this.showError('Месяц должен быть от 1 до 12');
            return false;
        }

        return true;
    }

    /**
     * Отправка запроса на сервер
     * @param {Object} data
     * @returns {Promise}
     */
    async sendRequest(data) {
        const response = await fetch('/api/train/route', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(data)
        });

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        return await response.json();
    }

    /**
     * Обработка ответа от сервера
     * @param {Object} response
     */
    handleResponse(response) {
        if (response.error) {
            const errorMsg = Array.isArray(response.error)
                ? response.error.join('<br>')
                : response.error;
            this.showError(errorMsg);
            this.resultSection.classList.add('hidden');
            return;
        }

        if (response.success === false) {
            this.showError(response.message || 'Произошла ошибка');
            this.resultSection.classList.add('hidden');
            return;
        }

        this.showSuccess('Маршрут успешно загружен');
        this.displayRouteData(response);
    }

    /**
     * Отображение данных маршрута
     * @param {Object} data
     */
    displayRouteData(data) {
        // Отображаем информацию о поезде
        this.displayTrainInfo(data.train_description || {});

        // Отображаем список маршрутов
        this.displayRouteList(data.route_list || []);

        // Показываем секцию с результатами
        this.resultSection.classList.remove('hidden');
    }

    /**
     * Отображение информации о поезде
     * @param {Object} trainInfo
     */
    displayTrainInfo(trainInfo) {
        const html = `
            <div class="info-grid">
                <div class="info-item">
                    <div class="label">Номер поезда</div>
                    <div class="value">${trainInfo.number || 'Не указан'}</div>
                </div>
                <div class="info-item">
                    <div class="label">Название</div>
                    <div class="value">${trainInfo.name || 'Не указано'}</div>
                </div>
                <div class="info-item">
                    <div class="label">Станция отправления</div>
                    <div class="value">${trainInfo.from || 'Не указана'}</div>
                </div>
                <div class="info-item">
                    <div class="label">Станция назначения</div>
                    <div class="value">${trainInfo.to || 'Не указана'}</div>
                </div>
            </div>
        `;

        this.trainInfo.innerHTML = html;
    }

    /**
     * Отображение списка маршрутов
     * @param {Array} routeList
     */
    displayRouteList(routeList) {
        if (!routeList || routeList.length === 0) {
            this.routeContainer.innerHTML = '<p>Маршруты не найдены</p>';
            return;
        }

        // Преобразуем в массив, если это один объект
        const routes = Array.isArray(routeList) ? routeList : [routeList];

        const html = routes.map((route, index) => this.createRouteHTML(route, index)).join('');
        this.routeContainer.innerHTML = html;

        // Добавляем обработчики для раскрытия маршрутов
        this.addRouteToggleListeners();
    }

    /**
     * Создание HTML для маршрута
     * @param {Object} route
     * @param {number} index
     * @returns {string}
     */
    createRouteHTML(route, index) {
        const stopList = route.stop_list || [];
        const stops = Array.isArray(stopList) ? stopList : [stopList];

        const stopRows = stops.map(stop => `
            <tr>
                <td>${stop.stop || 'Не указана'}</td>
                <td>${stop.arrival_time || '-'}</td>
                <td>${stop.departure_time || '-'}</td>
                <td>${stop.stop_time || '0'} мин</td>
            </tr>
        `).join('');

        return `
            <div class="route-item">
                <div class="route-header" data-route="${index}">
                    <span class="route-name">${route.name || 'Маршрут'}</span>
                    <span class="toggle-icon">▼</span>
                </div>
                <div class="route-content" id="route-${index}">
                    <table class="stop-table">
                        <thead>
                            <tr>
                                <th>Станция</th>
                                <th>Прибытие</th>
                                <th>Отправление</th>
                                <th>Стоянка</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${stopRows}
                        </tbody>
                    </table>
                </div>
            </div>
        `;
    }

    /**
     * Добавление обработчиков для раскрытия маршрутов
     */
    addRouteToggleListeners() {
        document.querySelectorAll('.route-header').forEach(header => {
            header.addEventListener('click', () => {
                const routeId = header.dataset.route;
                const content = document.getElementById(`route-${routeId}`);
                const icon = header.querySelector('.toggle-icon');

                content.classList.toggle('expanded');
                icon.textContent = content.classList.contains('expanded') ? '▲' : '▼';
            });
        });
    }

    /**
     * Показ сообщения об ошибке
     * @param {string} message
     */
    showError(message) {
        this.messageContainer.innerHTML = `
            <div class="error-message">
                <strong>Ошибка!</strong> ${message}
            </div>
        `;
    }

    /**
     * Показ сообщения об успехе
     * @param {string} message
     */
    showSuccess(message) {
        this.messageContainer.innerHTML = `
            <div class="success-message">
                <strong>Успешно!</strong> ${message}
            </div>
        `;
    }

    /**
     * Очистка сообщений
     */
    clearMessages() {
        this.messageContainer.innerHTML = '';
    }

    /**
     * Показ индикатора загрузки
     */
    showLoading() {
        const button = this.form.querySelector('button[type="submit"]');
        button.innerHTML = '<span class="loading"></span> Поиск...';
        button.disabled = true;
        this.clearMessages();
    }

    /**
     * Скрытие индикатора загрузки
     */
    hideLoading() {
        const button = this.form.querySelector('button[type="submit"]');
        button.innerHTML = 'Найти маршрут';
        button.disabled = false;
    }
}

// Инициализация приложения после загрузки DOM
document.addEventListener('DOMContentLoaded', () => {
    new TrainRouteApp();
});