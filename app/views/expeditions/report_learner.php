<?php
/**
 * @var array<string, mixed> $route
 * @var array<string, mixed> $learner
 * @var list<array<string, mixed>> $attempts
 * @var list<array{skill: string, average: float, cases: int}> $skills
 * @var list<array<string, mixed>> $lessons
 */
use App\Core\View;
use App\Services\ExpeditionRules;

$path = '/instructor/routes/' . (int) $route['id'] . '/expeditions';
$tones = ['won' => 'good', 'lost' => 'bad', 'active' => 'warn'];
$stops = count(ExpeditionRules::LEVELS);
?>
<div class="mx-auto max-w-4xl stack">
    <a class="back" href="<?= e(url($path)) ?>"><?= icon('back') ?>Seguimiento de la ruta</a>
    <div class="page-head"><div><h1><?= icon('compass', 'h1-icon') ?><?= e($learner['name']) ?></h1><p><?= e($route['name']) ?><?= ($learner['ficha'] ?? '') !== '' ? ' · Ficha ' . e($learner['ficha']) : '' ?></p></div><?php if ($attempts !== []): ?><a class="btn btn-secondary" href="<?= e(url("{$path}/" . (int) $learner['user_id'] . '/pdf')) ?>"><?= icon('download') ?>Descargar PDF</a><?php endif ?></div>
<?php if ($attempts === []): ?>
    <div class="card empty"><?= icon('compass') ?><p>Aún no juega esta expedición.</p></div>
<?php else: ?>
    <dl class="grid-stats">
        <div class="stat"><dt>Intentos</dt><dd><?= (int) $learner['attempts'] ?></dd></div>
        <div class="stat"><dt>Completadas</dt><dd><?= (int) $learner['won'] ?></dd></div>
        <div class="stat"><dt>Llegó hasta</dt><dd class="text-lg"><?= (int) $learner['won'] > 0 ? 'El final' : 'Parada ' . (int) $learner['furthest_stop'] . " de {$stops}" ?></dd></div>
    </dl>
    <?= View::partial('partials/expedition_skills', ['skills' => $skills, 'empty' => 'Aparecerán cuando termine su primer caso.']) ?>
<?php if ($lessons !== []): ?>
    <section class="card" aria-labelledby="repasar">
        <h2 id="repasar">Para conversar</h2>
        <p class="hint">Decisiones por mejorar en su expedición terminada más reciente.</p>
        <ul class="mt-4 grid gap-5">
<?php foreach ($lessons as $lesson): ?>
            <li class="grid gap-1"><h3><?= e($lesson['case']) ?></h3><p class="text-muted whitespace-pre-line"><?= e($lesson['text']) ?></p><p><strong>Eligió:</strong> <?= e($lesson['choice']) ?></p><p><strong>Funcionaba mejor:</strong> <?= e($lesson['better']) ?></p></li>
<?php endforeach ?>
        </ul>
    </section>
<?php endif ?>
    <section class="card" aria-labelledby="intentos">
        <h2 id="intentos">Intentos</h2>
        <p class="hint"><?= (int) $learner['attempts'] > count($attempts) ? 'Los ' . count($attempts) . ' más recientes. ' : '' ?>El resultado de cada caso es sobre 100.</p>
        <ol class="mt-4 grid gap-6">
<?php foreach ($attempts as $attempt): $done = array_filter($attempt['map']['stops'], static fn(array $s): bool => $s['result'] !== null); ?>
            <li class="grid gap-2">
                <h3 class="flex flex-wrap items-center gap-2"><?= e(format_date($attempt['started_at'], true)) ?> <?= badge($attempt['status'] === 'active' ? 'En curso' : label($attempt['status']), $tones[$attempt['status']] ?? '') ?></h3>
                <p>Parada <?= $attempt['current_stop'] + 1 ?> de <?= count($attempt['map']['stops']) ?>, con <?= $attempt['confidence'] ?> de confianza.</p>
<?php if ($done !== []): ?>
                <ul class="grid gap-1">
<?php foreach ($done as $index => $stop): $option = $stop['options'][$stop['chosen']]; ?>
                    <li><span class="hint">Parada <?= (int) $index + 1 ?>:</span> <?= $option['type'] === 'case' ? e($option['title']) . ' · <strong>' . percent($stop['result']['percent']) . '</strong>' : 'Pausa de reflexión' ?></li>
<?php endforeach ?>
                </ul>
<?php endif ?>
            </li>
<?php endforeach ?>
        </ol>
    </section>
<?php endif ?>
</div>
