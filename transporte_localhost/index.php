<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
requireLogin();

$authUser = getLoggedInUser();

$today = new DateTimeImmutable('now');
$serviceDate = $_GET['fecha'] ?? getCurrentServiceDate($today);
$messages = $_SESSION['flash_messages'] ?? [];
unset($_SESSION['flash_messages']);

$dbError = null;
$vehicleUsage = [];
$pending = [];
$freeByDestination = [1 => 0, 2 => 0, 3 => 0, 4 => 0];

try {
    $vehicleUsage = getVehicleUsageByDate($serviceDate);
    $pending = getPendingRequestsByDate($serviceDate);
    $freeByDestination = getFreeSlotsByDestination($serviceDate);
} catch (Throwable $e) {
    $dbError = 'No se pudo conectar a MySQL. Verifica que Apache/MySQL esten iniciados y que exista la BD "transporte_app".';
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Transporte</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 2rem; background: #f6f7fb; color: #222; }
        h1, h2 { margin-bottom: .5rem; }
        .card { background: #fff; border: 1px solid #ddd; border-radius: 8px; padding: 1rem; margin-bottom: 1rem; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
        label { display: block; margin: .4rem 0; font-weight: bold; }
        input, select, button { width: 100%; padding: .6rem; margin-bottom: .7rem; }
        button { background: #1f6feb; color: white; border: none; border-radius: 6px; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: .5rem; text-align: left; }
        .ok { color: #137333; }
        .warn { color: #b06000; }
        .err { color: #a50e0e; }
        @media (max-width: 850px) { .grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <h1>Registro de Solicitudes de Transporte</h1>
    <p>Operador: <strong><?= htmlspecialchars((string) ($authUser['full_name'] ?? '')) ?></strong> (<span><?= htmlspecialchars((string) ($authUser['username'] ?? '')) ?></span>) — <a href="logout.php">Cerrar sesión</a></p>
    <p>Hora de salida permitida: <strong>08:00 a 16:00</strong>. Capacidad máxima por vehículo: <strong>4 pasajeros</strong>.</p>

    <?php if ($dbError === null): ?>
        <div class="card">
            <h2>Disponibilidad para el <?= htmlspecialchars($serviceDate) ?></h2>
            <p>
                Cupos libres ese día:
                <strong>Sur <?= (int) $freeByDestination[1] ?></strong> ·
                <strong>Norte <?= (int) $freeByDestination[2] ?></strong> ·
                <strong>Este <?= (int) $freeByDestination[3] ?></strong> ·
                <strong>Oeste <?= (int) $freeByDestination[4] ?></strong>
            </p>
            <p style="margin:0;color:#555;font-size:.95rem;">Si un destino muestra 0, todos los vehículos de esa zona están llenos para esa fecha (no hay carros disponibles con cupo).</p>
        </div>
    <?php endif; ?>

    <?php if ($dbError !== null): ?>
        <div class="card">
            <h2>Error de conexión</h2>
            <p class="err"><?= htmlspecialchars($dbError) ?></p>
        </div>
    <?php endif; ?>

    <?php if (!empty($messages)): ?>
        <div class="card">
            <h2>Mensajes</h2>
            <ul>
                <?php foreach ($messages as $msg): ?>
                    <li class="<?= htmlspecialchars($msg['type']) ?>"><?= htmlspecialchars($msg['text']) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="grid">
        <div class="card">
            <h2>Nueva solicitud de pasajeros</h2>
            <form action="procesar.php" method="post">
                <label for="trip_date">Día del viaje</label>
                <input id="trip_date" name="service_date" type="date" required value="<?= htmlspecialchars($serviceDate) ?>">

                <label for="departure_time">Hora de salida deseada</label>
                <input id="departure_time" name="departure_time" type="time" required value="08:00" min="08:00" max="16:00" step="300">

                <label for="passenger_name">Nombre del pasajero responsable</label>
                <input id="passenger_name" name="passenger_name" type="text" required maxlength="100">

                <label for="passengers_count">Cantidad de pasajes (máximo 4)</label>
                <input id="passengers_count" name="passengers_count" type="number" min="1" max="4" value="1" required>

                <label for="destination">Destino</label>
                <select id="destination" name="destination" required>
                    <option value="">Seleccione</option>
                    <option value="1">Sur</option>
                    <option value="2">Norte</option>
                    <option value="3">Este</option>
                    <option value="4">Oeste</option>
                </select>

                <button type="submit">Registrar y asignar</button>
            </form>
            <p style="margin:.75rem 0 0;color:#555;font-size:.95rem;">El día y la hora son los que eligió el pasajero. La tabla de arriba muestra si aún hay cupos ese día por zona.</p>
        </div>

        <div class="card">
            <h2>Ver estado por fecha</h2>
            <form action="index.php" method="get">
                <label for="fecha">Fecha de atención</label>
                <input id="fecha" name="fecha" type="date" value="<?= htmlspecialchars($serviceDate) ?>">
                <button type="submit">Consultar</button>
            </form>
            <p>Mostrando datos para: <strong><?= htmlspecialchars($serviceDate) ?></strong> (misma fecha que puedes usar en “Nueva solicitud”).</p>
        </div>
    </div>

    <div class="card">
        <h2>Uso de vehículos ese día</h2>
        <table>
            <thead>
                <tr>
                    <th>Vehículo</th>
                    <th>Destino</th>
                    <th>Capacidad</th>
                    <th>Ocupación</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($vehicleUsage as $v): ?>
                    <?php
                        $isFull = (int) $v['used_slots'] >= (int) $v['capacity'];
                        $state = $isFull ? 'Vehículo lleno' : 'Disponible';
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($v['code']) ?></td>
                        <td><?= htmlspecialchars(destinationLabel((int) $v['destination'])) ?></td>
                        <td><?= (int) $v['capacity'] ?></td>
                        <td><?= (int) $v['used_slots'] ?> / <?= (int) $v['capacity'] ?></td>
                        <td class="<?= $isFull ? 'warn' : 'ok' ?>"><?= $state ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Solicitudes pendientes</h2>
        <?php if (empty($pending)): ?>
            <p>No hay solicitudes pendientes para esta fecha.</p>
        <?php else: ?>
            <table>
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Pasajero</th>
                    <th>Pasajes</th>
                    <th>Destino</th>
                    <th>Hora salida deseada</th>
                    <th>Hora de solicitud</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($pending as $row): ?>
                    <tr>
                        <td><?= (int) $row['id'] ?></td>
                        <td><?= htmlspecialchars($row['passenger_name']) ?></td>
                        <td><?= (int) $row['passengers_count'] ?></td>
                        <td><?= htmlspecialchars(destinationLabel((int) $row['destination'])) ?></td>
                        <td><?= htmlspecialchars(substr((string) $row['departure_time'], 0, 5)) ?></td>
                        <td><?= htmlspecialchars($row['request_time']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>
