CREATE DATABASE IF NOT EXISTS transporte_app CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE transporte_app;

DROP TABLE IF EXISTS assignments;
DROP TABLE IF EXISTS transport_requests;
DROP TABLE IF EXISTS vehicles;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE vehicles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    destination TINYINT UNSIGNED NOT NULL,
    capacity TINYINT UNSIGNED NOT NULL DEFAULT 4,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_destination_range CHECK (destination BETWEEN 1 AND 4),
    CONSTRAINT chk_capacity_positive CHECK (capacity > 0)
) ENGINE=InnoDB;

CREATE TABLE transport_requests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    passenger_name VARCHAR(100) NOT NULL,
    passengers_count TINYINT UNSIGNED NOT NULL DEFAULT 1,
    departure_time TIME NOT NULL,
    destination TINYINT UNSIGNED NOT NULL,
    request_time DATETIME NOT NULL,
    service_date DATE NOT NULL,
    status ENUM('PENDIENTE', 'ASIGNADA', 'ASIGNACION_EN_PROCESO') NOT NULL DEFAULT 'PENDIENTE',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_request_destination_range CHECK (destination BETWEEN 1 AND 4),
    CONSTRAINT chk_passengers_count_range CHECK (passengers_count BETWEEN 1 AND 4)
) ENGINE=InnoDB;

CREATE TABLE assignments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id INT UNSIGNED NOT NULL UNIQUE,
    vehicle_id INT UNSIGNED NOT NULL,
    assigned_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_assignments_request FOREIGN KEY (request_id) REFERENCES transport_requests(id) ON DELETE CASCADE,
    CONSTRAINT fk_assignments_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT INTO vehicles (code, destination, capacity) VALUES
('VEH-01', 1, 4),
('VEH-02', 2, 4),
('VEH-03', 3, 4),
('VEH-04', 4, 4),
('VEH-05', 1, 4),
('VEH-06', 2, 4),
('VEH-07', 3, 4),
('VEH-08', 4, 4),
('VEH-09', 1, 4),
('VEH-10', 2, 4);

INSERT INTO users (username, full_name, password_hash) VALUES
('operador1', 'Operador Demo', '$2y$10$lk4YuCHBKHcBQsVV0uMvGu5YSi9xkRJa8LZK.SnTLwhHhf87U3buC');
