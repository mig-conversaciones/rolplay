<?php
/** @var list<array<string, mixed>> $routes */
?>
<div class="stack">
    <div class="page-head">
        <div><h1><?= icon('route', 'h1-icon') ?>Rutas de aprendizaje</h1><p>Agrupa escenarios en un orden y asígnalos a tus fichas.</p></div>
        <a class="btn" href="<?= e(url('/instructor/routes/create')) ?>"><?= icon('plus') ?>Crear ruta</a>
    </div>
<?php if ($routes === []): ?>
    <div class="card empty"><?= icon('route') ?><p>Aún no hay rutas. Crea la primera para guiar a tus aprendices.</p></div>
<?php else: ?>
    <ul class="grid-cards">
<?php foreach ($routes as $route): $id = (int) $route['id']; $count = count($route['scenario_ids']); ?>
        <li class="card flex flex-col gap-3">
            <h2><?= e($route['name']) ?></h2>
            <p class="line-clamp-3 text-muted"><?= e($route['description']) ?></p>
            <p class="hint"><?= $count ?> <?= $count === 1 ? 'escenario' : 'escenarios' ?> · <?= $route['groups'] === [] ? 'Para todas las fichas' : 'Fichas ' . e(implode(', ', $route['groups'])) ?></p>
            <div class="row mt-auto">
                <a class="btn btn-secondary" href="<?= e(url("/instructor/routes/{$id}")) ?>" aria-label="Ver ruta: <?= e($route['name']) ?>">Ver</a>
<?php if ($route['mode'] === 'expedicion'): ?>
                <a class="btn btn-quiet" href="<?= e(url("/instructor/routes/{$id}/expeditions")) ?>" aria-label="Seguimiento de la ruta: <?= e($route['name']) ?>"><?= icon('chart') ?>Seguimiento</a>
<?php endif ?>
                <a class="btn btn-quiet" href="<?= e(url("/instructor/routes/{$id}/edit")) ?>" aria-label="Editar ruta: <?= e($route['name']) ?>"><?= icon('pencil') ?>Editar</a>
            </div>
        </li>
<?php endforeach ?>
    </ul>
<?php endif ?>
</div>
