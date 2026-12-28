<?php
/**
 * @var list<array<string, mixed>> $routes
 * @var bool $expeditions
 */
?>
<div class="stack">
    <div class="page-head"><div><h1><?= icon('route', 'h1-icon') ?>Mis rutas</h1><p>Los escenarios que tu instructor preparó para tu ficha.</p></div></div>
<?php if ($routes === []): ?>
    <div class="card empty"><?= icon('route') ?><p>No tienes rutas vigentes. Mientras tanto, puedes practicar con cualquier escenario.</p><a class="btn" href="<?= e(url('/scenarios')) ?>">Ver escenarios</a></div>
<?php else: ?>
    <ul class="grid-cards">
<?php foreach ($routes as $route): $total = count($route['scenario_ids']); ?>
        <li class="card flex flex-col gap-3">
            <h2><?= e($route['name']) ?></h2>
<?php if ($expeditions && $route['mode'] === 'expedicion'): ?>
            <div><?= badge('Expedición', 'good') ?></div>
<?php endif ?>
            <p class="line-clamp-3 text-muted"><?= e($route['description']) ?></p>
            <div class="skill mt-auto"><span>Avance</span><span><?= (int) $route['completed'] ?> de <?= $total ?></span><progress class="meter" max="<?= max(1, $total) ?>" value="<?= (int) $route['completed'] ?>" aria-label="Avance de la ruta"></progress></div>
<?php if ($route['end_date'] !== null): ?>
            <p class="hint">Disponible hasta el <?= e(format_date($route['end_date'])) ?></p>
<?php endif ?>
            <a class="btn" href="<?= e(url('/routes/' . (int) $route['id'])) ?>" aria-label="Abrir ruta: <?= e($route['name']) ?>">Abrir ruta</a>
        </li>
<?php endforeach ?>
    </ul>
<?php endif ?>
</div>
