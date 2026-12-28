<?php
/**
 * @var array<string, mixed> $summary
 * @var list<array<string, mixed>> $learners
 * @var list<array<string, mixed>> $scenarios
 * @var list<array<string, mixed>> $alerts
 * @var list<string> $fichas
 * @var list<string> $areas
 * @var list<array<string, mixed>> $expeditionRoutes
 * @var string $selectedFicha
 * @var string $selectedArea
 */
?>
<div class="stack">
    <div class="page-head">
        <div><h1><?= icon('chart', 'h1-icon') ?>Seguimiento</h1><p>Avance de los aprendices y resultados por escenario.</p></div>
<?php if ($selectedFicha !== ''): ?>
        <a class="btn" href="<?= e(url('/instructor/reports/group') . '?' . http_build_query(['ficha' => $selectedFicha])) ?>"><?= icon('download') ?>Informe de la ficha <?= e($selectedFicha) ?></a>
<?php endif ?>
    </div>
    <dl class="grid-stats">
        <div class="stat"><dt>Aprendices activos</dt><dd><?= (int) ($summary['total_learners'] ?? 0) ?></dd></div>
        <div class="stat"><dt>Simulaciones</dt><dd><?= (int) ($summary['total_sessions'] ?? 0) ?></dd></div>
        <div class="stat"><dt>Terminadas</dt><dd><?= (int) ($summary['completed_sessions'] ?? 0) ?></dd></div>
        <div class="stat"><dt>Promedio sobre 100</dt><dd><?= percent($summary['average_score'] ?? null) ?></dd></div>
    </dl>
    <search class="card"><form class="filters" method="get" action="<?= e(url('/instructor')) ?>">
        <div class="field"><label for="ficha">Ficha</label><select class="input" id="ficha" name="ficha"><option value="">Todas</option><?php foreach ($fichas as $ficha): ?><option<?= $ficha === $selectedFicha ? ' selected' : '' ?>><?= e($ficha) ?></option><?php endforeach ?></select></div>
        <div class="field"><label for="area">Área de los escenarios</label><select class="input" id="area" name="area"><option value="">Todas</option><?php foreach ($areas as $area): ?><option<?= attrs(['value' => $area, 'selected' => $area === $selectedArea]) ?>><?= e(label($area)) ?></option><?php endforeach ?></select></div>
        <button class="btn btn-secondary">Filtrar</button>
    </form></search>
<?php if ($alerts !== []): ?>
    <section class="notice is-warning" aria-labelledby="alertas"><?= icon('alert') ?>
        <div><h2 class="text-lg text-inherit" id="alertas">Necesitan acompañamiento</h2>
            <p>Terminaron dos o más simulaciones con un promedio de 40 o menos.</p>
            <ul class="mt-2 grid gap-1"><?php foreach ($alerts as $alert): ?><li><strong><?= e($alert['name']) ?></strong>: <?= percent($alert['average_score']) ?> sobre 100<?= ($alert['ficha'] ?? '') !== '' ? ', ficha ' . e($alert['ficha']) : '' ?></li><?php endforeach ?></ul>
        </div>
    </section>
<?php endif ?>
<?php if ($expeditionRoutes !== []): ?>
    <section class="card" aria-labelledby="expediciones">
        <h2 id="expediciones">Expediciones</h2>
        <p class="hint">Quién juega cada ruta, hasta dónde llega y qué conviene reforzar.</p>
        <ul class="mt-3 grid gap-1">
<?php foreach ($expeditionRoutes as $route): ?>
            <li><a class="btn btn-quiet" href="<?= e(url('/instructor/routes/' . (int) $route['id'] . '/expeditions')) ?>"><?= icon('compass') ?><?= e($route['name']) ?></a></li>
<?php endforeach ?>
        </ul>
    </section>
<?php endif ?>
    <section class="card table-wrap">
<?php if ($learners === []): ?>
        <h2>Aprendices</h2><div class="empty"><?= icon('users') ?><p>No hay aprendices en esta ficha.</p></div>
<?php else: ?>
        <table class="table">
            <caption>Aprendices</caption>
            <thead><tr><th scope="col">Nombre</th><th scope="col">Ficha</th><th scope="col" class="num">Terminadas</th><th scope="col" class="num">Promedio</th><th scope="col" class="num">Mejor</th><th scope="col" class="num">Logros</th><th scope="col"><span class="sr-only">Informe</span></th></tr></thead>
            <tbody>
<?php foreach ($learners as $learner): ?>
                <tr>
                    <th scope="row"><?= e($learner['name']) ?></th>
                    <td data-label="Ficha"><?= e($learner['ficha'] ?: '—') ?></td>
                    <td data-label="Terminadas" class="num"><?= (int) $learner['completed_sessions'] ?> de <?= (int) $learner['total_sessions'] ?></td>
                    <td data-label="Promedio" class="num"><?= percent($learner['average_score']) ?></td>
                    <td data-label="Mejor" class="num"><?= percent($learner['best_score']) ?></td>
                    <td data-label="Logros" class="num"><?= (int) $learner['achievements_count'] ?></td>
                    <td><div class="actions"><a class="btn btn-quiet" href="<?= e(url('/instructor/reports/individual/' . (int) $learner['user_id'])) ?>" aria-label="PDF: informe de <?= e($learner['name']) ?>"><?= icon('download') ?>PDF</a></div></td>
                </tr>
<?php endforeach ?>
            </tbody>
        </table>
<?php endif ?>
    </section>
    <section class="card table-wrap">
        <table class="table">
            <caption>Escenarios</caption>
            <thead><tr><th scope="col">Escenario</th><th scope="col">Área</th><th scope="col" class="num">Partidas</th><th scope="col" class="num">Terminadas</th><th scope="col" class="num">Promedio</th></tr></thead>
            <tbody>
<?php foreach ($scenarios as $scenario): ?>
                <tr>
                    <th scope="row"><a href="<?= e(url('/scenarios/' . (int) $scenario['id'] . '/review')) ?>"><?= e($scenario['title']) ?></a></th>
                    <td data-label="Área"><?= e(label($scenario['area'])) ?></td>
                    <td data-label="Partidas" class="num"><?= (int) $scenario['sessions_count'] ?></td>
                    <td data-label="Terminadas" class="num"><?= (int) $scenario['completed_count'] ?></td>
                    <td data-label="Promedio" class="num"><?= percent($scenario['avg_score']) ?></td>
                </tr>
<?php endforeach ?>
            </tbody>
        </table>
    </section>
</div>
