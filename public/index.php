<?php

declare(strict_types=1);

use App\Core\Env;
use App\Core\Router;

// Error handling: safe default until .env is loaded
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('default_charset', 'UTF-8');

if (!headers_sent()) {
    header('Content-Type: text/html; charset=utf-8');
}

// Ensure session is available early with secure cookie settings
if (session_status() !== PHP_SESSION_ACTIVE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
               || ($_SERVER['SERVER_PORT'] ?? 80) == 443;
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

$root = dirname(__DIR__);

// 1) Autoload (Composer if available, otherwise local autoloader)
$composerAutoload = $root . '/vendor/autoload.php';
if (file_exists($composerAutoload)) {
    require $composerAutoload;
} else {
    require $root . '/app/core/Autoload.php';
}

// 2) Load environment variables (.env)
Env::load($root . '/.env');

// 2.1) Apply debug mode from env
ini_set('display_errors', (getenv('APP_DEBUG') === 'true') ? '1' : '0');

// 3) Load configuration files (best-effort)
$configDir = $root . '/config';
if (is_dir($configDir)) {
    foreach (glob($configDir . '/*.php') ?: [] as $configFile) {
        $configKey = basename($configFile, '.php');
        $configValue = require $configFile;
        if (!isset($GLOBALS['config']) || !is_array($GLOBALS['config'])) {
            $GLOBALS['config'] = [];
        }
        $GLOBALS['config'][$configKey] = $configValue;
    }
}

// 3.1) Apply basic runtime config
$appConfig = $GLOBALS['config']['app'] ?? [];
$timezone = $appConfig['timezone'] ?? ($_ENV['APP_TIMEZONE'] ?? 'UTC');
date_default_timezone_set($timezone);

// 4) Define routes and dispatch
try {
    $router = new Router();
    require $root . '/app/routes.php';
    $router->dispatch();
} catch (\RuntimeException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    $debug = getenv('APP_DEBUG') === 'true';
    echo $debug
        ? '<pre>' . htmlspecialchars($e->getMessage()) . '</pre>'
        : '<p>Error interno del servidor. Por favor, intenta más tarde.</p>';
}
