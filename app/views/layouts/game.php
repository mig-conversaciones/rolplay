<?php
/**
 * Pantallas del modo Expedición. public/assets/js/game/shell.js cambia #pantalla sin recargar.
 *
 * @var string $appName
 * @var ?array{type: string, message: string} $flash
 * @var array<string, string> $avatar
 * @var string $content
 */
$flashIcons = ['success' => 'check', 'error' => 'error', 'warning' => 'alert'];
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($title ?? '') !== '' ? $title . ' · ' . $appName : $appName) ?></title>
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#10162f">
    <meta name="csrf-token" content="<?= e(\App\Core\Controller::csrfToken()) ?>">
    <link rel="icon" type="image/png" href="<?= e(asset('images/favicon.png')) ?>">
    <link rel="preload" href="<?= e(url('/assets/fonts/pixel.woff2')) ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= e(asset('css/game.css')) ?>">
    <script type="module" src="<?= e(asset('js/game/main.js')) ?>"></script>
</head>
<body>
<a class="skip" href="#pantalla">Saltar al juego</a>
<div class="sound" id="sonido" role="group" aria-label="Sonido" hidden>
    <button type="button" class="tool" data-sound="music" aria-pressed="false" aria-label="Música"><?= icon('music') ?></button>
    <button type="button" class="tool" data-sound="effects" aria-pressed="false" aria-label="Efectos de sonido"><?= icon('volume') ?></button>
</div>
<main id="pantalla" tabindex="-1"<?= ($usesPuter ?? false) ? ' data-full' : '' ?>>
<?php if ($flash !== null): ?>
    <p class="toast is-<?= e($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= icon($flashIcons[$flash['type']] ?? 'info') ?><span><?= e($flash['message']) ?></span></p>
<?php endif ?>
    <script type="application/json" id="jugador"><?= json_for_script($avatar) ?></script>
    <?= $content ?>
</main>
<dialog class="pop" id="confirmar" aria-labelledby="confirmar-titulo" aria-describedby="confirmar-texto">
    <h2 id="confirmar-titulo">¿Seguro?</h2>
    <p id="confirmar-texto"></p>
    <form method="dialog" class="row">
        <button class="btn btn-alt" value="cancel" autofocus>Cancelar</button>
        <button class="btn btn-stop" value="ok" data-confirm-ok>Continuar</button>
    </form>
</dialog>
</body>
</html>
