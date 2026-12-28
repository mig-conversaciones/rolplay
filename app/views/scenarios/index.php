<?php
/**
 * @var list<array<string, mixed>> $scenarios
 * @var list<int> $completedIds
 * @var bool $fromRoute
 */
$areas = array_unique(array_map(static fn(array $s): string => label($s['area']), $scenarios));
sort($areas);
?>
<div class="stack">
    <div class="page-head">
        <div>
            <h1><?= icon('clipboard', 'h1-icon') ?><?= $fromRoute ? 'Escenarios de tu ruta' : 'Elige un escenario' ?></h1>
            <p><?= $fromRoute ? 'Estos son los que te faltan. Al terminarlos verás el catálogo completo.' : 'Cada uno te pone ante una situación de trabajo. Decide, mira qué pasa y vuelve a intentarlo.' ?></p>
        </div>
    </div>
<?php if ($scenarios === []): ?>
    <div class="card empty"><?= icon('clipboard') ?><p>Todavía no hay escenarios activos. Tu instructor puede crear uno desde un programa.</p></div>
<?php else: ?>
<?php if (count($scenarios) > 6): ?>
    <search class="card">
        <form class="filters" data-list-filter="escenarios">
            <div class="field"><label for="buscar">Buscar</label><input class="input" type="search" id="buscar" name="text" autocomplete="off"></div>
            <div class="field"><label for="area">Área</label>
                <select class="input" id="area" name="area"><option value="">Todas</option><?php foreach ($areas as $area): ?><option><?= e($area) ?></option><?php endforeach ?></select>
            </div>
        </form>
        <p class="hint mt-3" role="status" data-list-count><?= count($scenarios) ?> escenarios</p>
    </search>
<?php endif ?>
    <ul class="grid-cards" id="escenarios">
<?php foreach ($scenarios as $scenario): ?>
        <?= \App\Core\View::partial('partials/scenario_card', ['scenario' => $scenario, 'done' => in_array((int) $scenario['id'], $completedIds, true)]) ?>
<?php endforeach ?>
    </ul>
<?php endif ?>
</div>
