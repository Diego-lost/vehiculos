<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
requireLogin();

$_SESSION['flash_messages'] = [];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$passengerName = trim((string) ($_POST['passenger_name'] ?? ''));
$passengersCount = (int) ($_POST['passengers_count'] ?? 0);
$destination = (int) ($_POST['destination'] ?? 0);
$serviceDateRaw = trim((string) ($_POST['service_date'] ?? ''));
$departureTimeRaw = trim((string) ($_POST['departure_time'] ?? ''));

$redirectDate = $serviceDateRaw !== '' ? $serviceDateRaw : getCurrentServiceDate(new DateTimeImmutable('now'));

if (
    $passengerName === ''
    || $passengersCount < 1
    || $passengersCount > 4
    || $destination < 1
    || $destination > 4
    || $serviceDateRaw === ''
    || $departureTimeRaw === ''
) {
    $_SESSION['flash_messages'][] = [
        'type' => 'err',
        'text' => 'Datos inválidos. Complete día del viaje, hora de salida, nombre, cantidad de pasajes (1..4) y destino.',
    ];
    header('Location: index.php?fecha=' . urlencode($redirectDate));
    exit;
}

$tripDate = DateTimeImmutable::createFromFormat('Y-m-d', $serviceDateRaw);
if ($tripDate === false || $tripDate->format('Y-m-d') !== $serviceDateRaw) {
    $_SESSION['flash_messages'][] = [
        'type' => 'err',
        'text' => 'La fecha del viaje no es válida.',
    ];
    header('Location: index.php');
    exit;
}

$today = new DateTimeImmutable('today');
if ($tripDate < $today) {
    $_SESSION['flash_messages'][] = [
        'type' => 'err',
        'text' => 'El día del viaje no puede ser anterior a hoy.',
    ];
    header('Location: index.php?fecha=' . urlencode($serviceDateRaw));
    exit;
}

if (!inAllowedDepartureWindow($departureTimeRaw)) {
    $_SESSION['flash_messages'][] = [
        'type' => 'err',
        'text' => 'La hora de salida debe estar entre 08:00 y 16:00.',
    ];
    header('Location: index.php?fecha=' . urlencode($serviceDateRaw));
    exit;
}

if (preg_match('/^\d{2}:\d{2}$/', $departureTimeRaw)) {
    $departureTimeSql = $departureTimeRaw . ':00';
} elseif (preg_match('/^\d{2}:\d{2}:\d{2}$/', $departureTimeRaw)) {
    $departureTimeSql = $departureTimeRaw;
} else {
    $_SESSION['flash_messages'][] = [
        'type' => 'err',
        'text' => 'Formato de hora no válido.',
    ];
    header('Location: index.php?fecha=' . urlencode($serviceDateRaw));
    exit;
}

$serviceDate = $serviceDateRaw;
$now = new DateTimeImmutable('now');
$insideOfficeHours = inAllowedTime($now);

try {
    $requestStatus = $insideOfficeHours ? 'ASIGNACION_EN_PROCESO' : 'PENDIENTE';
    $requestId = createRequest(
        $passengerName,
        $destination,
        $passengersCount,
        $departureTimeSql,
        $serviceDate,
        $requestStatus
    );
} catch (Throwable $e) {
    $_SESSION['flash_messages'][] = [
        'type' => 'err',
        'text' => 'No se pudo guardar la solicitud. Revisa MySQL, config.php y que exista la columna departure_time (ejecuta sql/migration_departure_and_trip_date.sql si hace falta).',
    ];
    header('Location: index.php?fecha=' . urlencode($serviceDate));
    exit;
}

if (!$insideOfficeHours) {
    $_SESSION['flash_messages'][] = [
        'type' => 'warn',
        'text' => 'Registro fuera del horario de atención del sistema (08:00–16:00). La solicitud queda pendiente para el día ' . $serviceDate . '.',
    ];
    header('Location: index.php?fecha=' . urlencode($serviceDate));
    exit;
}

$assignment = assignVehicleToRequest($requestId, $destination, $passengersCount, $serviceDate);
$departureLabel = substr($departureTimeSql, 0, 5);

if ($assignment !== null) {
    $destinationName = destinationLabel($destination);
    $_SESSION['flash_messages'][] = [
        'type' => 'ok',
        'text' => "Asignado a {$assignment['code']} ({$destinationName}) el {$serviceDate} a las {$departureLabel} para {$passengersCount} pasaje(s). Ocupación: {$assignment['used_slots']}/{$assignment['capacity']}.",
    ];
} else {
    db()->prepare('UPDATE transport_requests SET status = "PENDIENTE" WHERE id = :id')->execute([':id' => $requestId]);
    $vehiclesCount = countVehiclesByDestination($destination);
    $destinationName = destinationLabel($destination);
    $fullMessage = $vehiclesCount > 0
        ? "Vehículo lleno para destino {$destinationName} el {$serviceDate}. No hay cupos para {$passengersCount} pasaje(s) (hora solicitada: {$departureLabel})."
        : "No hay vehículos configurados para destino {$destinationName}.";

    $_SESSION['flash_messages'][] = [
        'type' => 'warn',
        'text' => $fullMessage,
    ];
}

header('Location: index.php?fecha=' . urlencode($serviceDate));
exit;
