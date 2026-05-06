<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/auth.php';

logoutUser();
header('Location: login.php');
exit;
