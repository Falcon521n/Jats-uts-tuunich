<?php

declare(strict_types=1);

/** Construye la conexión PDO usando la configuración local o las variables del entorno. */

// Detecta si estás en local (XAMPP, etc.) o en el hosting
$serverName = $_SERVER['SERVER_NAME'] ?? 'localhost';
$esLocal = in_array($serverName, ['localhost', '127.0.0.1', '::1'], true) || PHP_SAPI === 'cli';

if ($esLocal) {
    // Base de datos local (XAMPP)
    $host     = '127.0.0.1';
    $database = 'joyeria';
    $username = 'root';
    $password = '';
} else {
    // InfinityFree
    $host     = 'sql205.infinityfree.com';
    $database = 'if0_43536409_mi_bd';
    $username = 'if0_43536409';
    $password = 'TU_NUEVA_CONTRASEÑA';
}

$dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $host, $database);

return new PDO($dsn, $username, $password, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);