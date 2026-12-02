<?php

declare(strict_types=1);

/** Inicializa la sesión, la conexión y las dependencias comunes de la aplicación. */

require_once __DIR__ . '/Support/functions.php';

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

try {
    $pdo = require __DIR__ . '/../config/database.php';
} catch (PDOException | RuntimeException $exception) {
    error_log('Database initialization failed: ' . $exception->getMessage());
    http_response_code(503);
    header('Content-Type: text/html; charset=utf-8');
    exit(
        '<!doctype html><html lang="es"><meta charset="utf-8"><title>Servicio no disponible</title>'
        . '<body><h1>Servicio temporalmente no disponible</h1>'
        . '<p>Verifica las credenciales de la base de datos y que el esquema del proyecto esté importado.</p></body></html>'
    );
}
