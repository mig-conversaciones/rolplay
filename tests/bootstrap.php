<?php

declare(strict_types=1);

use App\Core\Env;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

error_reporting(E_ALL);
$envFile = getenv('APP_ENV_FILE') ?: $root . '/.env.testing';
// El servidor que abren las pruebas Http hereda esta variable y usa la misma base.
putenv('APP_ENV_FILE=' . $envFile);
Env::load($envFile);
date_default_timezone_set(Env::get('APP_TIMEZONE', 'America/Bogota'));

// Las pruebas escriben datos: nunca deben apuntar a una base real.
if (!str_ends_with(Env::get('DB_DATABASE'), '_test')) {
    fwrite(STDERR, "Las pruebas necesitan una base de datos cuyo nombre termine en _test. Copia .env.testing.example como .env.testing.\n");
    exit(1);
}

$_SESSION = [];
