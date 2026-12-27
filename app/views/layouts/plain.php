<?php
/**
 * Página mínima: no necesita sesión ni base de datos.
 *
 * @var string $appName
 * @var string $content
 */
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($title ?? '') !== '' ? $title . ' · ' . $appName : $appName) ?></title>
    <meta name="robots" content="noindex">
    <link rel="icon" type="image/png" href="<?= e(asset('images/favicon.png')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="grid place-items-center p-4">
<main class="w-full max-w-lg"><?= $content ?></main>
</body>
</html>
