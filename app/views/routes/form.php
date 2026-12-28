<?php
/**
 * @var ?int $routeId
 * @var array<string, mixed> $old
 * @var array<string, list<string>> $errors
 * @var list<array<string, mixed>> $scenarios
 * @var bool $expeditions
 */
$selected = $old['scenario_ids'] ?? [];
// Los elegidos van primero y en su orden: ese es el orden de la ruta.
$byId = array_column($scenarios, null, 'id');
$ordered = array_filter(array_map(static fn(int $id): ?array => $byId[$id] ?? null, $selected));
$rest = array_filter($scenarios, static fn(array $s): bool => !in_array((int) $s['id'], $selected, true));
$back = $routeId === null ? '/instructor/routes' : "/instructor/routes/{$routeId}";
?>
<div class="mx-auto max-w-3xl stack">
    <a class="back" href="<?= e(url($back)) ?>"><?= icon('back') ?>Volver</a>
    <h1><?= icon('route', 'h1-icon') ?><?= $routeId === null ? 'Crear ruta' : 'Editar ruta' ?></h1>
    <form class="card form" method="post" action="<?= e(url('/instructor/routes' . ($routeId === null ? '' : "/{$routeId}"))) ?>" data-once>
        <?= csrf_field() ?>
        <?= field('name', 'Nombre', ['value' => $old['name'] ?? '', 'errors' => $errors, 'attrs' => ['required' => true, 'minlength' => 4, 'maxlength' => 255]]) ?>
        <?= field('description', 'Descripción', ['type' => 'textarea', 'value' => $old['description'] ?? '', 'errors' => $errors, 'attrs' => ['maxlength' => 2000, 'rows' => 3]]) ?>
        <?= field('groups', 'Fichas', ['value' => implode(', ', $old['groups'] ?? []), 'errors' => $errors, 'hint' => 'Sepáralas con comas. Si lo dejas vacío, la ruta será para todas.', 'attrs' => ['autocomplete' => 'off']]) ?>
        <fieldset>
            <legend>Cómo se juega</legend>
<?php if (!$expeditions): ?>
            <p class="hint">Administración apagó el modo Expedición. Puedes elegirlo, pero los aprendices verán la ruta como lista hasta que se active.</p>
<?php endif ?>
<?php foreach ([
    'lista' => ['Lista', 'Los aprendices ven todos los escenarios y los juegan en el orden que quieran.'],
    'expedicion' => ['Expedición', 'Un mapa distinto en cada intento, con caminos para elegir y confianza que se puede agotar. Necesita al menos 5 escenarios; con 9 o más de distinta dificultad hay más variedad.'],
] as $mode => [$name, $hint]): ?>
            <label class="check"><input type="radio" name="mode" value="<?= $mode ?>"<?= ($old['mode'] ?? 'lista') === $mode ? ' checked' : '' ?>><span><?= $name ?><br><span class="hint"><?= $hint ?></span></span></label>
<?php endforeach ?>
        </fieldset>
        <div class="form-grid">
            <?= field('start_date', 'Desde', ['type' => 'date', 'value' => $old['start_date'] ?? '', 'errors' => $errors]) ?>
            <?= field('end_date', 'Hasta', ['type' => 'date', 'value' => $old['end_date'] ?? '', 'errors' => $errors]) ?>
        </div>
        <fieldset<?= attrs(['aria-describedby' => isset($errors['scenario_ids']) ? 'escenarios-error' : null]) ?>>
            <legend>Escenarios</legend>
            <p class="hint">Marca los que forman la ruta. Usa «Subir» para cambiar su orden. Los borradores aparecen aquí cuando se aprueban.</p>
<?php if (isset($errors['scenario_ids'])): ?>
            <p class="error" id="escenarios-error"><?= e(implode(' ', $errors['scenario_ids'])) ?></p>
<?php endif ?>
            <ul class="mt-2 max-h-[28rem] overflow-y-auto well rounded-2xl px-3" data-sortable>
<?php foreach ([...$ordered, ...$rest] as $scenario): $sid = (int) $scenario['id']; ?>
                <li data-title="<?= e($scenario['title']) ?>" class="flex flex-wrap items-center justify-between gap-3 border-b border-line last:border-0">
                    <label class="check"><input type="checkbox" name="scenario_ids[]" value="<?= $sid ?>"<?= in_array($sid, $selected, true) ? ' checked' : '' ?>><span><?= e($scenario['title']) ?><br><span class="hint"><?= e(label($scenario['area'])) ?> · <?= e(label($scenario['difficulty'])) ?><?= (bool) $scenario['is_active'] ? '' : ' · Oculto para aprendices' ?></span></span></label>
                    <button type="button" class="btn btn-quiet" data-move-up aria-label="Subir: <?= e($scenario['title']) ?>">Subir</button>
                </li>
<?php endforeach ?>
            </ul>
            <p class="sr-only" role="status" data-sort-status></p>
        </fieldset>
        <div class="row"><button class="btn">Guardar ruta</button><a class="btn btn-secondary" href="<?= e(url($back)) ?>">Cancelar</a></div>
    </form>
</div>
