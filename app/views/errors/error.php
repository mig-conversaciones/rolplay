<?php
/**
 * @var int $status
 * @var string $message
 */
$heading = match (true) {
    $status === 404 => 'No encontramos esta página',
    $status === 403 => 'No tienes acceso a esta página',
    $status === 419 => 'La página caducó',
    $status === 503 => 'Estamos en mantenimiento',
    default => 'No pudimos completar la acción',
};
?>
<div class="card stack">
    <img src="<?= e(asset('images/mark.webp')) ?>" alt="" width="64" height="64">
    <div>
        <h1><?= e($heading) ?></h1>
        <p class="mt-2"><?= e($message) ?></p>
        <p class="hint mt-2">Código <?= (int) $status ?></p>
    </div>
<?php if ($status !== 503): ?>
    <a class="btn" href="<?= e(url('/')) ?>">Ir al inicio</a>
<?php endif ?>
</div>
