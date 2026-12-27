<?php

declare(strict_types=1);

use App\Core\Env;
use App\Core\ErrorHandler;

$root = dirname(__DIR__);

require $root . '/vendor/autoload.php';

Env::load(getenv('APP_ENV_FILE') ?: $root . '/.env');
date_default_timezone_set(Env::get('APP_TIMEZONE', 'America/Bogota'));
ErrorHandler::register();
