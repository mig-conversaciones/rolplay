<?php
/**
 * @var array<string, mixed> $route
 * @var list<array<string, mixed>> $scenarios
 */
$id = (int) $route['id'];
?>
<div class="mx-auto max-w-4xl stack">
    <a class="back" href="<?= e(url('/instructor/routes')) ?>"><?= icon('back') ?>Rutas</a>
    <div class="page-head">
        <div><h1><?= icon('route', 'h1-icon') ?><?= e($route['name']) ?></h1><p><?= e($route['description']) ?></p></div>
        <a class="btn" href="<?= e(url("/instructor/routes/{$id}/edit")) ?>"><?= icon('pencil') ?>Editar ruta</a>
    </div>
    <dl class="grid-stats">
        <div class="stat"><dt>Fichas</dt><dd class="text-lg"><?= $route['groups'] === [] ? 'Todas' : e(implode(', ', $route['groups'])) ?></dd></div>
        <div class="stat"><dt>Desde</dt><dd class="text-lg"><?= $route['start_date'] === null ? 'Sin fecha' : e(format_date($route['start_date'])) ?></dd></div>
        <div class="stat"><dt>Hasta</dt><dd class="text-lg"><?= $route['end_date'] === null ? 'Sin fecha' : e(format_date($route['end_date'])) ?></dd></div>
    </dl>
    <section class="card">
        <h2>Escenarios en orden</h2>
<?php if ($scenarios === []): ?>
        <p class="mt-3 text-muted">Los escenarios de esta ruta ya no existen. Edítala para elegir otros.</p>
<?php else: ?>
        <ol class="trail mt-5">
<?php foreach ($scenarios as $scenario): ?>
            <li><div><h3><a href="<?= e(url('/scenarios/' . (int) $scenario['id'])) ?>"><?= e($scenario['title']) ?></a></h3><p class="hint"><?= e(label($scenario['area'])) ?> · <?= e(label($scenario['difficulty'])) ?><?= (bool) $scenario['is_active'] ? '' : ' · Oculto para aprendices' ?></p></div></li>
<?php endforeach ?>
        </ol>
<?php endif ?>
    </section>
</div>
