<?php

declare(strict_types=1);

/**
 * Comprueba desde fuera un sitio ya publicado.
 *
 *   php scripts/release_smoke_check.php https://roleplayedu.com
 *   SMOKE_AUTH=usuario:clave php scripts/release_smoke_check.php https://staging.roleplayedu.com
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$base = rtrim($_SERVER['argv'][1] ?? '', '/');
if (!preg_match('#^https?://[^/]+$#', $base)) {
    fwrite(STDERR, "Uso: php scripts/release_smoke_check.php https://dominio\n");
    exit(2);
}

/** @var array<string, array{list<int>, string}> $checks ruta => estados admitidos y texto que debe aparecer */
$checks = [
    '/' => [[200], 'RolPlay EDU'],
    '/manual_app.html' => [[200], 'Manual'],
    '/assets/offline.zip' => [[200], "PK\x03\x04"],
    '/offline/' => [[200], 'Simulador offline'],
    '/offline/assets/js/motor.js' => [[200], ''],
    '/online/login' => [[200], 'name="email"'],
    '/online/register' => [[200], 'name="email"'],
    '/online/assets/css/app.css' => [[200], ''],
    '/online/scenarios' => [[302, 303], ''],
    '/online/admin' => [[302, 303], ''],
    '/online/no-existe' => [[404], ''],
];
$private = [
    '.env', '.env.example', '.htaccess', 'composer.json', 'composer.lock', 'README.md', 'ACCESOS_SISTEMA.md', 'phpunit.xml',
    'app/bootstrap.php', 'config/', 'database/schema.sql', 'database/rolplay_edu.sql', 'docs/', 'scripts/migrate.php', 'storage/logs/',
    'storage/.htpasswd', 'tests/', 'vendor/autoload.php', 'public/uploads/programs/', 'public/reports/',
];
foreach ($private as $path) {
    $checks['/online/' . $path] = [[403, 404], ''];
}

$multi = curl_multi_init();
$handles = [];
foreach (array_keys($checks) as $path) {
    $handle = curl_init($base . $path);
    curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_HEADER => true]);
    if (($auth = getenv('SMOKE_AUTH')) !== false) {
        curl_setopt($handle, CURLOPT_USERPWD, $auth);
    }
    curl_multi_add_handle($multi, $handle);
    $handles[$path] = $handle;
}
do {
    curl_multi_exec($multi, $running);
    curl_multi_select($multi);
} while ($running > 0);

$failed = 0;
foreach ($handles as $path => $handle) {
    [$statuses, $text] = $checks[$path];
    $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $body = (string) curl_multi_getcontent($handle);
    $problem = match (true) {
        !in_array($status, $statuses, true) => "estado {$status}, se esperaba " . implode(' o ', $statuses),
        $text !== '' && !str_contains($body, $text) => 'falta el contenido esperado',
        $path === '/online/login' && stripos($body, 'content-security-policy: default-src') === false => 'falta la política de seguridad',
        default => null,
    };
    $failed += $problem === null ? 0 : 1;
    echo $problem === null ? "bien   {$path}\n" : "FALLA  {$path}: {$problem}\n";
}
echo $failed === 0 ? "Todo correcto\n" : "{$failed} fallos\n";
exit($failed === 0 ? 0 : 1);
