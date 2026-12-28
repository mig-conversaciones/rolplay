<?php
/**
 * @var array<string, mixed> $route
 * @var array{ficha: string, jugo: string} $filters
 * @var list<string> $fichas
 * @var array{learners: int, players: int, won: int, lost: int, active: int} $summary
 * @var list<array<string, mixed>> $support
 * @var list<array{skill: string, average: float, cases: int}> $skills
 * @var list<array<string, mixed>> $cases
 * @var list<array<string, mixed>> $learners
 * @var array{page: int, total: int, totalPages: int} $pagination
 */
use App\Core\View;
use App\Services\ExpeditionRules;

$id = (int) $route['id'];
$path = "/instructor/routes/{$id}/expeditions";
$query = http_build_query(array_filter($filters));
$stops = count(ExpeditionRules::LEVELS);
?>
<div class="stack">
    <a class="back" href="<?= e(url("/instructor/routes/{$id}")) ?>"><?= icon('back') ?>Volver a la ruta</a>
    <div class="page-head"><div><h1><?= icon('compass', 'h1-icon') ?>Seguimiento de la expedición</h1><p><?= e($route['name']) ?></p></div><a class="btn btn-secondary" href="<?= e(url("{$path}/pdf" . ($query === '' ? '' : "?{$query}"))) ?>"><?= icon('download') ?>Descargar PDF</a></div>
    <search class="card"><form class="filters" method="get" action="<?= e(url($path)) ?>">
        <div class="field"><label for="ficha">Ficha</label><select class="input" id="ficha" name="ficha"><option value="">Todas</option><?php foreach ($fichas as $ficha): ?><option<?= attrs(['value' => $ficha, 'selected' => $ficha === $filters['ficha']]) ?>><?= e($ficha) ?></option><?php endforeach ?></select></div>
        <div class="field"><label for="jugo">Aprendices de la tabla</label><select class="input" id="jugo" name="jugo"><?php foreach (['' => 'Todos', 'si' => 'Ya jugaron', 'no' => 'Aún no juegan'] as $key => $text): ?><option<?= attrs(['value' => $key, 'selected' => $key === $filters['jugo']]) ?>><?= $text ?></option><?php endforeach ?></select></div>
        <button class="btn btn-secondary">Filtrar</button>
    </form></search>
    <dl class="grid-stats">
        <div class="stat"><dt>Aprendices que jugaron</dt><dd><?= $summary['players'] ?> de <?= $summary['learners'] ?></dd></div>
        <div class="stat"><dt>Expediciones completadas</dt><dd><?= $summary['won'] ?></dd></div>
        <div class="stat"><dt>No superadas</dt><dd><?= $summary['lost'] ?></dd></div>
        <div class="stat"><dt>En curso</dt><dd><?= $summary['active'] ?></dd></div>
    </dl>
<?php if ($support !== []): ?>
    <section class="notice is-warning" aria-labelledby="apoyo"><?= icon('alert') ?>
        <div><h2 class="text-lg text-inherit" id="apoyo">Necesitan acompañamiento</h2>
            <p>Terminaron dos o más expediciones y aún no superan ninguna.</p>
            <ul class="mt-2 grid gap-1"><?php foreach ($support as $person): ?><li><a class="text-inherit underline" href="<?= e(url("{$path}/" . (int) $person['user_id'])) ?>"><?= e($person['name']) ?></a>: <?= (int) $person['lost'] ?> intentos, llegó a la parada <?= (int) $person['furthest_stop'] ?> de <?= $stops ?></li><?php endforeach ?></ul>
        </div>
    </section>
<?php endif ?>
    <?= View::partial('partials/expedition_skills', ['skills' => $skills, 'empty' => 'Aparecerán cuando alguien termine su primer caso.']) ?>
<?php if ($cases !== []): ?>
    <section class="card table-wrap">
        <table class="table">
            <caption>Casos con el promedio más bajo</caption>
            <thead><tr><th scope="col">Caso</th><th scope="col">Nivel</th><th scope="col" class="num">Veces jugado</th><th scope="col" class="num">Promedio</th></tr></thead>
            <tbody>
<?php foreach ($cases as $case): ?>
                <tr>
                    <th scope="row"><a href="<?= e(url('/scenarios/' . (int) $case['id'] . '/review')) ?>"><?= e($case['title']) ?></a></th>
                    <td data-label="Nivel"><?= e(label($case['difficulty'])) ?></td>
                    <td data-label="Veces jugado" class="num"><?= (int) $case['plays'] ?></td>
                    <td data-label="Promedio" class="num"><?= percent($case['average']) ?></td>
                </tr>
<?php endforeach ?>
            </tbody>
        </table>
    </section>
<?php endif ?>
    <section class="card stack table-wrap" aria-label="Aprendices">
<?php if ($learners === []): ?>
        <h2>Aprendices</h2>
        <div class="empty"><?= icon('users') ?><p><?= $filters['ficha'] . $filters['jugo'] === '' ? 'Aún no hay aprendices en las fichas de esta ruta.' : 'Ningún aprendiz coincide con estos filtros.' ?></p></div>
<?php else: ?>
        <table class="table">
            <caption>Aprendices</caption>
            <thead><tr><th scope="col">Nombre</th><th scope="col">Ficha</th><th scope="col" class="num">Intentos</th><th scope="col" class="num">Completadas</th><th scope="col">Llegó hasta</th><th scope="col">Último intento</th><th scope="col"><span class="sr-only">Detalle</span></th></tr></thead>
            <tbody>
<?php foreach ($learners as $learner): $played = (int) $learner['attempts'] > 0; ?>
                <tr>
                    <th scope="row"><?= e($learner['name']) ?></th>
                    <td data-label="Ficha"><?= e($learner['ficha'] ?: '—') ?></td>
                    <td data-label="Intentos" class="num"><?= (int) $learner['attempts'] ?></td>
                    <td data-label="Completadas" class="num"><?= (int) $learner['won'] ?></td>
                    <td data-label="Llegó hasta"><?= match (true) { !$played => 'Aún no juega', (int) $learner['won'] > 0 => 'El final', default => 'Parada ' . (int) $learner['furthest_stop'] . " de {$stops}" } ?></td>
                    <td data-label="Último intento"><?= e(format_date($learner['last_started'])) ?></td>
                    <td><?php if ($played): ?><div class="actions"><a class="btn btn-quiet" href="<?= e(url("{$path}/" . (int) $learner['user_id'])) ?>" aria-label="Ver detalle de <?= e($learner['name']) ?>">Ver detalle</a></div><?php endif ?></td>
                </tr>
<?php endforeach ?>
            </tbody>
        </table>
        <?= View::partial('partials/pager', ['pagination' => $pagination, 'filters' => $filters, 'path' => $path]) ?>
<?php endif ?>
    </section>
</div>
