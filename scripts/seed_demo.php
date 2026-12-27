<?php

declare(strict_types=1);

/**
 * Crea una cuenta ficticia por rol para probar en local o en staging.
 *
 *   php scripts/seed_demo.php
 *
 * La contraseña se genera al azar y se muestra una sola vez. Para fijarla, define DEMO_PASSWORD.
 */

use App\Models\User;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

$password = getenv('DEMO_PASSWORD') ?: bin2hex(random_bytes(6));
$users = new User();
foreach (['aprendiz' => 'Andrea Demo', 'instructor' => 'Iván Demo', 'admin' => 'Alex Demo'] as $role => $name) {
    $email = "{$role}@demo.test";
    if ($users->findByEmail($email) !== null) {
        echo "ya existe    {$email}\n";
        continue;
    }
    $users->create([
        'name' => $name,
        'email' => $email,
        'password' => password_hash($password, PASSWORD_DEFAULT),
        'role' => $role,
        'ficha' => $role === 'aprendiz' ? '2500001' : null,
    ]);
    echo "creada       {$email}  contraseña: {$password}\n";
}
