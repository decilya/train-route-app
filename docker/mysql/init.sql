CREATE DATABASE IF NOT EXISTS train_db;
USE train_db;

CREATE TABLE IF NOT EXISTS train_routes (
                                            id INT AUTO_INCREMENT PRIMARY KEY,
                                            train_number VARCHAR(10) NOT NULL,
    from_station VARCHAR(50) NOT NULL,
    to_station VARCHAR(50) NOT NULL,
    departure_day INT NOT NULL,
    departure_month INT NOT NULL,
    route_data JSON NOT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    INDEX idx_train_number (train_number),
    INDEX idx_stations (from_station, to_station),
    INDEX idx_date (departure_day, departure_month)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;