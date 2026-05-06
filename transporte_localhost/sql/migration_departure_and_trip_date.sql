-- Ejecutar solo si ya tenías la BD sin estos campos (phpMyAdmin → pestaña SQL).

USE transporte_app;

ALTER TABLE transport_requests
    ADD COLUMN departure_time TIME NOT NULL DEFAULT '08:00:00' AFTER passengers_count;
