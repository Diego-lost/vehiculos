<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/auth.php';

if (getLoggedInUser() !== null) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    try {
        if (loginUser($username, $password)) {
            header('Location: index.php');
            exit;
        }
        $error = 'Usuario o clave inválidos.';
    } catch (Throwable $e) {
        $error = 'No se pudo validar el acceso. Revisa la conexión a MySQL.';
    }
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ingreso personal - Transporte</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; background: #f6f7fb; color: #222; }
        .wrap { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1rem; }
        .card { width: 100%; max-width: 400px; background: #fff; border: 1px solid #ddd; border-radius: 8px; padding: 1.2rem; }
        label { display: block; margin: .6rem 0 .3rem; font-weight: bold; }
        input, button { width: 100%; padding: .65rem; margin-bottom: .8rem; }
        button { background: #1f6feb; color: #fff; border: none; border-radius: 6px; cursor: pointer; }
        .err { color: #a50e0e; margin-bottom: .8rem; }
        .help { color: #444; font-size: .9rem; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="card">
        <h1>Ingreso del personal</h1>
        <p style="margin:.5rem 0 1rem;color:#444;font-size:.95rem;">Acceso solo para quien registra solicitudes de pasajeros.</p>
        <?php if ($error !== ''): ?>
            <p class="err"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
        <form method="post" action="login.php">
            <label for="username">Usuario</label>
            <input id="username" name="username" type="text" required maxlength="50">

            <label for="password">Clave</label>
            <input id="password" name="password" type="password" required maxlength="100">

            <button type="submit">Iniciar sesión</button>
        </form>
        <p class="help">Demo operador: <strong>operador1</strong> | Clave: <strong>123456</strong></p>
    </div>
</div>
</body>
</html>
