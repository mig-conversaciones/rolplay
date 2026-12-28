<?php
/**
 * @var array<string, mixed> $scenario
 * @var array<string, mixed> $old
 * @var array<string, list<string>> $errors
 * @var ?string $message
 * @var string $revision
 * @var list<string> $suggested
 */
use App\Core\View;
use App\Services\ScenarioReviewService as Review;

$id = (int) $scenario['id'];
$areas = array_values(array_unique([...Review::AREAS, ...($old['area'] === '' ? [] : [$old['area']])]));
$part = static fn(string $name, array $data): string => View::partial("partials/{$name}", [...$data, 'skills' => $old['skills'], 'errors' => $errors]);
?>
<div class="mx-auto max-w-4xl stack">
    <a class="back" href="<?= e(url("/scenarios/{$id}/review")) ?>"><?= icon('back') ?>Volver a la revisión</a>
    <h1><?= icon('pencil', 'h1-icon') ?>Editar caso</h1>
<?php if ((bool) $scenario['is_active']): ?>
    <p class="notice is-warning"><?= icon('alert') ?><span>Este caso está publicado. Al guardar, los cambios llegan a las partidas nuevas. Las que ya empezaron no cambian.</span></p>
<?php endif ?>
<?php if ($message !== null || $errors !== []): ?>
    <p class="notice is-error" role="alert"><?= icon('error') ?><span><?= e($message ?? 'No se guardó. Corrige los campos marcados.') ?></span></p>
<?php endif ?>
<?php if (isset($errors['decisions'])): ?>
    <p class="notice is-error" role="alert"><?= icon('error') ?><span><?= e(implode(' ', $errors['decisions'])) ?></span></p>
<?php endif ?>
    <form class="stack" method="post" action="<?= e(url("/scenarios/{$id}")) ?>" id="editar" data-once data-max-decisions="<?= Review::MAX_DECISIONS ?>" data-max-options="<?= Review::MAX_OPTIONS ?>" data-max-skills="<?= Review::MAX_SKILLS ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="revision" value="<?= e($revision) ?>">
        <section class="card form">
            <h2>Datos del caso</h2>
            <?= field('title', 'Título', ['value' => $old['title'], 'errors' => $errors, 'attrs' => ['required' => true, 'minlength' => 4, 'maxlength' => 255]]) ?>
            <?= field('description', 'Presentación', ['type' => 'textarea', 'value' => $old['description'], 'errors' => $errors, 'hint' => 'Lo que se lee antes de empezar.', 'attrs' => ['required' => true, 'minlength' => 10, 'maxlength' => 2000, 'rows' => 3]]) ?>
            <div class="form-grid">
                <?= field('area', 'Área', ['type' => 'select', 'value' => $old['area'], 'errors' => $errors, 'choices' => array_combine($areas, array_map(label(...), $areas)), 'attrs' => ['required' => true]]) ?>
                <?= field('difficulty', 'Dificultad', ['type' => 'select', 'value' => $old['difficulty'], 'errors' => $errors, 'choices' => array_combine(Review::DIFFICULTIES, array_map(label(...), Review::DIFFICULTIES)), 'attrs' => ['required' => true]]) ?>
                <?= field('estimated_duration', 'Duración en minutos', ['type' => 'number', 'value' => $old['estimated_duration'], 'errors' => $errors, 'attrs' => ['required' => true, 'min' => 1, 'max' => 240]]) ?>
            </div>
        </section>
        <section class="card stack">
            <div><h2>Cómo se puntúa</h2><p class="mt-2">Cada opción suma o resta puntos por competencia, entre -<?= Review::MAX_POINTS ?> y <?= Review::MAX_POINTS ?>. La que más suma es la acertada. Deja vacía una casilla si la opción no influye en esa competencia.</p></div>
<?php foreach ($old['skills'] as $k => $skill): ?>
            <input type="hidden" name="skills[<?= $k ?>]" value="<?= e($skill) ?>">
<?php endforeach ?>
            <div class="filters" data-needs-js hidden>
                <div class="field"><label for="nueva-competencia">Otra competencia</label><input class="input" id="nueva-competencia" list="competencias" maxlength="100" autocomplete="off"></div>
                <button type="button" class="btn btn-secondary" data-add-skill><?= icon('plus') ?>Agregar competencia</button>
            </div>
            <p class="hint empty:hidden" role="status" data-edit-status></p>
            <datalist id="competencias"><?php foreach (array_diff($suggested, $old['skills']) as $skill): ?><option value="<?= e(label($skill)) ?>"></option><?php endforeach ?></datalist>
        </section>
        <div class="stack" data-decisions>
<?php foreach ($old['decisions'] as $i => $decision): ?>
            <?= $part('case_decision', ['i' => $i, 'decision' => $decision]) ?>
<?php endforeach ?>
        </div>
        <div data-needs-js hidden><button type="button" class="btn btn-secondary" data-add-decision><?= icon('plus') ?>Agregar decisión</button></div>
        <section class="card form">
            <h2>Cierre</h2>
            <?= field('closing', 'Aprendizaje principal', ['type' => 'textarea', 'value' => $old['closing'], 'errors' => $errors, 'hint' => 'Aparece con los resultados, al terminar.', 'attrs' => ['maxlength' => 3000, 'rows' => 3]]) ?>
        </section>
        <input type="hidden" name="complete" value="1">
        <div class="row"><button class="btn">Guardar cambios</button><a class="btn btn-secondary" href="<?= e(url("/scenarios/{$id}/review")) ?>">Cancelar</a></div>
    </form>
</div>
<template id="plantilla-decision"><?= $part('case_decision', ['i' => '__i__', 'decision' => ['text' => '', 'options' => []]]) ?></template>
<template id="plantilla-opcion"><?= $part('case_option', ['i' => '__i__', 'j' => '__j__', 'option' => ['text' => '', 'feedbackText' => '', 'scores' => []]]) ?></template>
<template id="plantilla-puntos"><?= View::partial('partials/case_score', ['i' => '__i__', 'j' => '__j__', 'k' => '__k__', 'skill' => '', 'value' => '', 'errors' => []]) ?></template>
<script type="module" src="<?= e(asset('js/scenario-edit.js')) ?>"></script>
