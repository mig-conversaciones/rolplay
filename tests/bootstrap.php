<?php

declare(strict_types=1);

// Bootstrap para el entorno de testing - no arranca el servidor HTTP
define('TESTING', true);

$root = dirname(__DIR__);

// Autoload de Composer (incluye las clases de la aplicacion)
require_once $root . '/vendor/autoload.php';

// Cargar variables de entorno desde .env (o .env.testing si existe)
$envFile = file_exists($root . '/.env.testing') ? $root . '/.env.testing' : $root . '/.env';
\App\Core\Env::load($envFile);

// Simular sesion PHP para tests que usen $_SESSION
if (session_status() === PHP_SESSION_NONE) {
    // En CLI no hay cookies reales, usamos sesion en memoria
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Strict']);
    @session_start();
}
