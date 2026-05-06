<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

date_default_timezone_set(TZ_NAME);

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 3,
    ];

    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    return $pdo;
}

function destinationLabel(int $destination): string
{
    $labels = [
        1 => 'Sur',
        2 => 'Norte',
        3 => 'Este',
        4 => 'Oeste',
    ];

    return $labels[$destination] ?? 'Desconocido';
}

function inAllowedTime(DateTimeImmutable $dt): bool
{
    $minutes = ((int) $dt->format('H') * 60) + (int) $dt->format('i');
    return $minutes >= 480 && $minutes <= 960;
}

function nextServiceDate(DateTimeImmutable $dt): string
{
    return $dt->modify('+1 day')->format('Y-m-d');
}

function getCurrentServiceDate(DateTimeImmutable $dt): string
{
    if (inAllowedTime($dt)) {
        return $dt->format('Y-m-d');
    }
    return nextServiceDate($dt);
}

/** Ventana de salida permitida para pasajeros: 08:00 a 16:00 (misma regla que registro). */
function inAllowedDepartureWindow(string $timeHm): bool
{
    $timeHm = trim($timeHm);
    if ($timeHm === '') {
        return false;
    }

    $parts = explode(':', $timeHm);
    $h = isset($parts[0]) ? (int) $parts[0] : 0;
    $m = isset($parts[1]) ? (int) $parts[1] : 0;
    $minutes = ($h * 60) + $m;

    return $minutes >= 480 && $minutes <= 960;
}

/**
 * Cupos libres por destino para una fecha (suma de capacidad − ocupación de cada vehículo activo).
 *
 * @return array<int, int> destination => cupos libres
 */
function getFreeSlotsByDestination(string $serviceDate): array
{
    $usage = getVehicleUsageByDate($serviceDate);
    $free = [1 => 0, 2 => 0, 3 => 0, 4 => 0];

    foreach ($usage as $v) {
        $dest = (int) $v['destination'];
        $cap = (int) $v['capacity'];
        $used = (int) $v['used_slots'];
        $free[$dest] += max(0, $cap - $used);
    }

    return $free;
}

function createRequest(
    string $passengerName,
    int $destination,
    int $passengersCount,
    string $departureTimeSql,
    string $serviceDate,
    string $status
): int {
    $sql = 'INSERT INTO transport_requests (passenger_name, destination, passengers_count, departure_time, request_time, service_date, status)
            VALUES (:passenger_name, :destination, :passengers_count, :departure_time, NOW(), :service_date, :status)';
    $stmt = db()->prepare($sql);
    $stmt->execute([
        ':passenger_name' => $passengerName,
        ':destination' => $destination,
        ':passengers_count' => $passengersCount,
        ':departure_time' => $departureTimeSql,
        ':service_date' => $serviceDate,
        ':status' => $status,
    ]);

    return (int) db()->lastInsertId();
}

function assignVehicleToRequest(int $requestId, int $destination, int $requestedSeats, string $serviceDate): ?array
{
    $sql = "SELECT v.id, v.code, v.capacity, COALESCE(SUM(tr.passengers_count), 0) AS used_slots
            FROM vehicles v
            LEFT JOIN assignments a ON a.vehicle_id = v.id
            LEFT JOIN transport_requests tr ON tr.id = a.request_id AND tr.service_date = :service_date
            WHERE v.destination = :destination AND v.is_active = 1
            GROUP BY v.id, v.code, v.capacity
            HAVING used_slots + :requested_seats <= v.capacity
            ORDER BY used_slots ASC, v.id ASC
            LIMIT 1";

    $stmt = db()->prepare($sql);
    $stmt->execute([
        ':service_date' => $serviceDate,
        ':destination' => $destination,
        ':requested_seats' => $requestedSeats,
    ]);

    $vehicle = $stmt->fetch();
    if (!$vehicle) {
        return null;
    }

    $insert = db()->prepare('INSERT INTO assignments (request_id, vehicle_id, assigned_at) VALUES (:request_id, :vehicle_id, NOW())');
    $insert->execute([
        ':request_id' => $requestId,
        ':vehicle_id' => (int) $vehicle['id'],
    ]);

    $update = db()->prepare('UPDATE transport_requests SET status = "ASIGNADA" WHERE id = :id');
    $update->execute([':id' => $requestId]);

    return [
        'id' => (int) $vehicle['id'],
        'code' => $vehicle['code'],
        'used_slots' => ((int) $vehicle['used_slots']) + $requestedSeats,
        'capacity' => (int) $vehicle['capacity'],
    ];
}

function countVehiclesByDestination(int $destination): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM vehicles WHERE destination = :destination AND is_active = 1');
    $stmt->execute([':destination' => $destination]);
    return (int) $stmt->fetchColumn();
}

function getVehicleUsageByDate(string $serviceDate): array
{
    $sql = "SELECT
                v.id,
                v.code,
                v.destination,
                v.capacity,
                COALESCE(SUM(tr.passengers_count), 0) AS used_slots
            FROM vehicles v
            LEFT JOIN assignments a ON a.vehicle_id = v.id
            LEFT JOIN transport_requests tr ON tr.id = a.request_id AND tr.service_date = :service_date
            WHERE v.is_active = 1
            GROUP BY v.id, v.code, v.destination, v.capacity
            ORDER BY v.destination ASC, v.id ASC";
    $stmt = db()->prepare($sql);
    $stmt->execute([':service_date' => $serviceDate]);
    return $stmt->fetchAll();
}

function getPendingRequestsByDate(string $serviceDate): array
{
    $sql = 'SELECT id, passenger_name, passengers_count, departure_time, destination, request_time, status
            FROM transport_requests
            WHERE service_date = :service_date AND status = "PENDIENTE"
            ORDER BY id DESC';
    $stmt = db()->prepare($sql);
    $stmt->execute([':service_date' => $serviceDate]);
    return $stmt->fetchAll();
}
