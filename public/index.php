<?php

declare(strict_types=1);

use App\Core\Router;

require dirname(__DIR__) . '/app/bootstrap.php';

$isHttps = ($_SERVER['HTTPS'] ?? 'off') !== 'off' || (int) ($_SERVER['SERVER_PORT'] ?? 80) === 443;

session_name($isHttps ? '__Host-rolplay' : 'rolplay');
session_start([
    'use_strict_mode' => true,
    'use_only_cookies' => true,
    'cookie_lifetime' => 0,
    'cookie_path' => '/',
    'cookie_secure' => $isHttps,
    'cookie_httponly' => true,
    // Lax permite entrar desde un enlace externo sin perder la sesión; los POST llevan token propio.
    'cookie_samesite' => 'Lax',
]);

$router = new Router();
require dirname(__DIR__) . '/app/routes.php';
$router->dispatch();
